<?php

declare(strict_types=1);

namespace App\Livewire\Parameters;

use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Exceptions\ParameterApprovalDenied;
use App\Domain\Parameter\Exceptions\ParameterNotFound;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Parameter\ParameterApprovalService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Maker side of parameter changes. A submitted value never reaches the
 * parameter row directly: it is stored as a PENDING request for another
 * approver (AGENTS.md §3.C.2).
 */
final class ParameterForm extends Component
{
    #[Locked]
    public ?int $parameterId = null;

    public string $value = '';

    public string $reason = '';

    public bool $forBranch = false;

    #[On('open-parameter-form')]
    public function open(int $parameterId): void
    {
        $this->authorize('request', SystemParameter::class);

        $parameter = SystemParameter::query()->findOrFail($parameterId, ['id', 'current_value']);

        $this->parameterId = (int) $parameter->getKey();
        $this->value = (string) $parameter->current_value;
        $this->reason = '';
        $this->forBranch = false;
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->parameterId = null;
        $this->value = '';
        $this->reason = '';
        $this->forBranch = false;
        $this->resetValidation();
    }

    #[Computed]
    public function parameter(): ?SystemParameter
    {
        if ($this->parameterId === null) {
            return null;
        }

        return SystemParameter::query()->find($this->parameterId);
    }

    /**
     * @return Collection<int, CoaAccount>
     */
    #[Computed]
    public function coaAccounts(): Collection
    {
        if ($this->parameter()?->data_type !== ParameterDataType::COA_ID) {
            return collect();
        }

        return CoaAccount::query()
            ->where('is_header', false)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);
    }

    public function save(): void
    {
        $this->authorize('request', SystemParameter::class);

        $parameter = $this->parameter();

        if ($parameter === null) {
            return;
        }

        $this->validate($this->rules(), [], $this->validationAttributes());

        $branchId = null;

        if ($this->forBranch && $parameter->is_branch_overridable) {
            $activeBranchId = (int) session(EnsureActiveBranchSelected::SESSION_KEY);
            $branchId = $activeBranchId > 0 ? $activeBranchId : null;
        }

        try {
            app(ParameterApprovalService::class)->request(
                $this->parameterId ?? 0,
                $this->value,
                $this->reason,
                (int) auth()->id(),
                $branchId,
            );
        } catch (ParameterApprovalDenied|ParameterNotFound $exception) {
            $this->addError('value', $exception->getMessage());

            return;
        }

        $this->close();
        $this->dispatch('parameter-requested');
        session()->flash('parameter-status', 'Pengajuan perubahan parameter menunggu persetujuan.');
    }

    /**
     * Array syntax required by rules/validation.md; rules mirror the storage
     * contract enforced by ParameterApprovalService::normalise().
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $valueRules = match ($this->parameter()?->data_type) {
            ParameterDataType::BOOLEAN => ['required', 'string', 'in:true,false,1,0'],
            ParameterDataType::INTEGER => ['required', 'regex:/^-?\d+$/'],
            ParameterDataType::DECIMAL => ['required', 'regex:/^-?\d+(\.\d{1,2})?$/'],
            ParameterDataType::JSON => ['required', 'string', 'json'],
            ParameterDataType::COA_ID => ['required', 'exists:coa_accounts,id'],
            default => ['required', 'string'],
        };

        return [
            'value' => $valueRules,
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationAttributes(): array
    {
        return [
            'value' => 'nilai parameter',
            'reason' => 'alasan perubahan',
        ];
    }

    public function render(): View
    {
        return view('livewire.parameters.parameter-form');
    }
}
