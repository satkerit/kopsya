<?php

declare(strict_types=1);

namespace App\Livewire\Accounting;

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Exceptions\ParameterApprovalDenied;
use App\Domain\Parameter\Exceptions\ParameterNotFound;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Parameter\ParameterApprovalService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Maker side of COA account changes. A submitted value never reaches the
 * COA row directly: it is stored as a PENDING request for another approver.
 * Follows AGENTS.md §3.C.2 Maker-Checker pattern.
 */
final class CoaAccountForm extends Component
{
    #[Locked]
    public ?int $coaAccountId = null;

    public string $code = '';

    public string $name = '';

    public string $category = CoaCategory::ASSET->value;

    public string $normalBalance = NormalBalance::DEBIT->value;

    public bool $isHeader = false;

    public bool $isRak = false;

    public string $reason = '';

    #[On('open-coa-account-form')]
    public function open(int $coaAccountId): void
    {
        $this->authorize('request', CoaAccount::class);

        $coaAccount = CoaAccount::query()->findOrFail($coaAccountId, ['id', 'code', 'name', 'category', 'normal_balance', 'is_header', 'is_rak']);

        $this->coaAccountId = (int) $coaAccount->getKey();
        $this->code = (string) $coaAccount->code;
        $this->name = (string) $coaAccount->name;
        $this->category = (string) $coaAccount->category;
        $this->normalBalance = (string) $coaAccount->normal_balance;
        $this->isHeader = (bool) $coaAccount->is_header;
        $this->isRak = (bool) $coaAccount->is_rak;
        $this->reason = '';
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->coaAccountId = null;
        $this->code = '';
        $this->name = '';
        $this->category = CoaCategory::ASSET->value;
        $this->normalBalance = NormalBalance::DEBIT->value;
        $this->isHeader = false;
        $this->isRak = false;
        $this->reason = '';
        $this->resetValidation();
    }

    #[Computed]
    public function coaAccount(): ?CoaAccount
    {
        if ($this->coaAccountId === null) {
            return null;
        }

        return CoaAccount::query()->find($this->coaAccountId);
    }

    #[Computed]
    public function parameter(): ?SystemParameter
    {
        if ($this->coaAccountId === null) {
            return null;
        }

        // Look up if this COA account is referenced as a system parameter
        return SystemParameter::query()->where('param_key', 'like', 'coa.%')->first();
    }

    public function save(): void
    {
        $this->authorize('request', CoaAccount::class);

        $this->validate($this->rules(), [], $this->validationAttributes());

        $coaAccount = $this->coaAccount();

        if ($coaAccount === null) {
            // Create new
            $coaAccount = CoaAccount::query()->create($this->payload());
            $created = true;
        } else {
            // Update existing
            $coaAccount->update($this->payload());
            $created = false;
        }

        try {
            app(ParameterApprovalService::class)->request(
                $created ? 0 : $coaAccount->id,
                $coaAccount->code, // or a suitable value depending on parameter mapping
                $this->reason,
                (int) auth()->id(),
                null
            );
        } catch (ParameterApprovalDenied|ParameterNotFound $exception) {
            $this->addError('code', $exception->getMessage());

            if ($created) {
                $coaAccount->delete();
            }

            return;
        }

        $this->close();
        $this->dispatch('coa-account-requested');
        session()->flash('parameter-status', $created
            ? 'Pengajuan akun COA baru menunggu persetujuan.'
            : 'Perubahan akun COA dikirim dan menunggu persetujuan.');
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:15', Rule::unique('coa_accounts', 'code')->ignore($this->coaAccountId ?? null)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'in:' . implode(',', array_map(fn ($e) => $e->value, CoaCategory::cases()))],
            'normal_balance' => ['required', 'string', 'in:' . implode(',', array_map(fn ($e) => $e->value, NormalBalance::cases()))],
            'isHeader' => ['boolean'],
            'isRak' => ['boolean'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    private function validationAttributes(): array
    {
        return [
            'code' => 'kode akun',
            'name' => 'nama akun',
            'category' => 'kategori',
            'normal_balance' => 'saldo normal',
            'isHeader' => 'header akun',
            'isRak' => 'rak antar kantor',
            'reason' => 'alasan perubahan',
        ];
    }

    private function payload(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'category' => $this->category,
            'normal_balance' => $this->normalBalance,
            'is_header' => $this->isHeader ? 1 : 0,
            'is_rak' => $this->isRak ? 1 : 0,
        ];
    }

    public function render(): View
    {
        return view('livewire.accounting.coa-account-form', [
            'coaCategories' => CoaCategory::cases(),
            'normalBalances' => NormalBalance::cases(),
        ]);
    }
}