<?php

declare(strict_types=1);

namespace App\Domain\Parameter;

use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Enums\ParameterRequestStatus;
use App\Domain\Parameter\Exceptions\ParameterApprovalDenied;
use App\Domain\Parameter\Exceptions\ParameterNotFound;
use App\Domain\Parameter\Models\BranchParameterOverride;
use App\Domain\Parameter\Models\ParameterAuditLog;
use App\Domain\Parameter\Models\ParameterChangeRequest;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Security\Models\Branch;
use Illuminate\Support\Facades\DB;

/**
 * Maker-checker queue for parameter changes (docs/04 §1).
 *
 * A maker files a PENDING request; a different user must approve it. Approval
 * re-runs every validation under a row lock so concurrent drift cannot sneak a
 * broken value past the checker, then writes the value and one audit row.
 */
final class ParameterApprovalService
{
    /**
     * Percentage keys that must always sum to exactly 100.00.
     *
     * @var list<string>
     */
    private const SHU_KEYS = [
        'shu.pct_reserve_fund',
        'shu.pct_member_capital',
        'shu.pct_member_business',
        'shu.pct_entity_zakat',
        'shu.pct_board_bonus',
    ];

    private const SHU_TOTAL = '100.00';

    public function __construct(private readonly ParameterService $parameters) {}

    public function request(
        int $parameterId,
        string $requestedValue,
        string $reason,
        int $requesterId,
        ?int $branchId = null,
    ): ParameterChangeRequest {
        $reason = trim($reason);

        if ($reason === '') {
            throw ParameterApprovalDenied::missingReason();
        }

        /** @var ParameterChangeRequest $request */
        $request = DB::transaction(function () use ($parameterId, $requestedValue, $reason, $requesterId, $branchId): ParameterChangeRequest {
            $parameter = $this->lockParameter($parameterId);

            $this->assertBranch($parameter, $branchId);
            $value = $this->normalise($parameter, $requestedValue);
            $this->assertShuTotal($parameter->param_key, $value);

            return ParameterChangeRequest::create([
                'parameter_id' => $parameter->id,
                'branch_id' => $branchId,
                'requested_value' => $value,
                'reason' => $reason,
                'requested_by' => $requesterId,
                'status' => ParameterRequestStatus::PENDING,
            ])->refresh();
        });

        return $request;
    }

    public function approve(int $requestId, int $approverId, string $ipAddress): ParameterChangeRequest
    {
        /** @var ParameterChangeRequest $request */
        $request = DB::transaction(function () use ($requestId, $approverId, $ipAddress): ParameterChangeRequest {
            $request = ParameterChangeRequest::query()->lockForUpdate()->find($requestId);

            if ($request === null) {
                throw ParameterNotFound::forRequest($requestId);
            }

            if ($request->status !== ParameterRequestStatus::PENDING) {
                throw ParameterApprovalDenied::alreadyProcessed($request->status->value);
            }

            if ($request->requested_by === $approverId) {
                throw ParameterApprovalDenied::selfApproval();
            }

            $parameter = $this->lockParameter($request->parameter_id);

            // Re-validate with the checker's lock held: state may have drifted.
            $this->assertBranch($parameter, $request->branch_id);
            $value = $this->normalise($parameter, $request->requested_value);
            $this->assertShuTotal($parameter->param_key, $value);

            $this->apply($parameter, $request->branch_id, $value, $request->requested_by, $approverId, $request->reason, $ipAddress);

            $request->forceFill([
                'status' => ParameterRequestStatus::APPROVED,
                'approved_by' => $approverId,
                'approved_at' => now(),
            ])->save();

            $this->parameters->flush();

            return $request->refresh();
        });

        return $request;
    }

    public function reject(int $requestId, int $reviewerId, string $reason): ParameterChangeRequest
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ParameterApprovalDenied::missingReason();
        }

        /** @var ParameterChangeRequest $request */
        $request = DB::transaction(function () use ($requestId, $reviewerId, $reason): ParameterChangeRequest {
            $request = ParameterChangeRequest::query()->lockForUpdate()->find($requestId);

            if ($request === null) {
                throw ParameterNotFound::forRequest($requestId);
            }

            if ($request->status !== ParameterRequestStatus::PENDING) {
                throw ParameterApprovalDenied::alreadyProcessed($request->status->value);
            }

            if ($request->requested_by === $reviewerId) {
                throw ParameterApprovalDenied::selfApproval();
            }

            $request->forceFill([
                'status' => ParameterRequestStatus::REJECTED,
                'approved_by' => $reviewerId,
                'rejection_reason' => $reason,
            ])->save();

            return $request->refresh();
        });

        return $request;
    }

    private function lockParameter(int $parameterId): SystemParameter
    {
        $parameter = SystemParameter::query()->lockForUpdate()->find($parameterId);

        if ($parameter === null) {
            throw ParameterNotFound::forId($parameterId);
        }

        return $parameter;
    }

    private function assertBranch(SystemParameter $parameter, ?int $branchId): void
    {
        if ($branchId === null) {
            return;
        }

        if (! $parameter->is_branch_overridable) {
            throw ParameterApprovalDenied::branchOverrideDenied($parameter->param_key);
        }

        if (! Branch::query()->whereKey($branchId)->exists()) {
            throw ParameterApprovalDenied::unknownBranch($branchId);
        }
    }

    private function normalise(SystemParameter $parameter, string $value): string
    {
        $value = trim($value);

        $valid = match ($parameter->data_type) {
            ParameterDataType::STRING => $value !== '',
            ParameterDataType::INTEGER => preg_match('/^-?\d+$/', $value) === 1,
            ParameterDataType::DECIMAL => preg_match('/^-?\d+(\.\d+)?$/', $value) === 1,
            ParameterDataType::BOOLEAN => in_array(strtolower($value), ['true', 'false', '1', '0'], true),
            ParameterDataType::JSON => json_validate($value),
            ParameterDataType::COA_ID => preg_match('/^\d-\d{2}-\d{2}-\d{2}$/', $value) === 1,
        };

        if (! $valid) {
            throw ParameterApprovalDenied::invalidValue(
                $parameter->param_key,
                'format '.$parameter->data_type->value.' tidak sesuai',
            );
        }

        return $parameter->data_type === ParameterDataType::DECIMAL
            ? bcadd($value, '0', 2)
            : $value;
    }

    private function assertShuTotal(string $key, string $requestedValue): void
    {
        if (! in_array($key, self::SHU_KEYS, true)) {
            return;
        }

        /** @var array<string, string> $current */
        $current = SystemParameter::query()
            ->whereIn('param_key', self::SHU_KEYS)
            ->pluck('current_value', 'param_key')
            ->all();

        $total = '0.00';

        foreach (self::SHU_KEYS as $shuKey) {
            $value = $shuKey === $key ? $requestedValue : (string) ($current[$shuKey] ?? '0');
            $total = bcadd($total, $value, 2);
        }

        if (bccomp($total, self::SHU_TOTAL, 2) !== 0) {
            throw ParameterApprovalDenied::shuTotal($total);
        }
    }

    private function apply(
        SystemParameter $parameter,
        ?int $branchId,
        string $newValue,
        int $changedBy,
        int $approvedBy,
        string $reason,
        string $ipAddress,
    ): void {
        $oldValue = $parameter->current_value;

        if ($branchId === null) {
            $parameter->forceFill([
                'current_value' => $newValue,
                'updated_by' => $approvedBy,
            ])->save();
        } else {
            $override = BranchParameterOverride::query()
                ->where('branch_id', $branchId)
                ->where('parameter_id', $parameter->id)
                ->first();

            $oldValue = $override->override_value ?? $parameter->current_value;

            BranchParameterOverride::query()->updateOrCreate(
                ['branch_id' => $branchId, 'parameter_id' => $parameter->id],
                ['override_value' => $newValue, 'approved_by' => $approvedBy],
            );
        }

        ParameterAuditLog::create([
            'parameter_id' => $parameter->id,
            'branch_id' => $branchId,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'reason' => $reason,
            'changed_by' => $changedBy,
            'approved_by' => $approvedBy,
            'ip_address' => $ipAddress,
        ]);
    }
}
