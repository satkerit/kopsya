<?php

declare(strict_types=1);

namespace App\Livewire\Teller;

use App\Domain\Accounting\Dto\JournalEntry;
use App\Domain\Accounting\Dto\JournalLine;
use App\Domain\Accounting\JournalEngineService;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Accounting\RakJournalBuilder;
use App\Domain\Parameter\ParameterService;
use App\Domain\Saving\Models\SavingAccount;
use App\Domain\Saving\SavingTransactionService;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Livewire\Teller\Concerns\AuthorizesTellerAccess;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Teller')]
final class TellerWorkstation extends Component
{
    use AuthorizesTellerAccess;

    public ?int $accountId = null;

    public string $type = 'DEPOSIT';

    public string $amount = '';

    public ?string $denom = null;

    public string $description = '';

    public ?int $lastTransactionId = null;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    /** Menampilkan lembar konfirmasi sebelum transaksi dieksekusi. */
    public bool $confirming = false;

    public function mount(): void
    {
        $this->authorizeTeller(self::TELLER_PERMISSIONS);
    }

    #[Computed]
    public function canTransact(): bool
    {
        return $this->hasTellerPermission('teller.transaction.create');
    }

    #[Computed]
    public function canViewPassbook(): bool
    {
        return $this->hasTellerPermission('teller.passbook.view');
    }

    #[Computed]
    public function canPrintSlip(): bool
    {
        return $this->hasTellerPermission('teller.slip.view');
    }

    #[On('account-selected')]
    public function setAccount(int $accountId): void
    {
        $this->accountId = $accountId;
        $this->reset('lastTransactionId', 'statusMessage', 'errorMessage');
    }

    #[Computed]
    public function account(): ?SavingAccount
    {
        return $this->accountId ? SavingAccount::query()->with(['member:id,name,cif', 'product:id,name,akad_type,deposit_coa_id,liability_coa_id', 'branch:id,code,name'])->find($this->accountId) : null;
    }

    /** @return array<string, array<int, string>> */
    private function rules(): array
    {
        return [
            'accountId' => ['required', 'integer'],
            'type' => ['required', 'in:DEPOSIT,WITHDRAWAL,SETOR_AWAL,SETOR_AKHIR'],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'description' => ['required', 'string', 'min:3', 'max:255'],
            'denom' => ['sometimes', 'string', 'nullable'],
        ];
    }

    /** Validasi input lalu tampilkan pratinjau sebelum dieksekusi. */
    public function prepareSubmit(): void
    {
        $this->reset('statusMessage', 'errorMessage');
        $this->validate($this->rules());
        $this->confirming = true;
    }

    public function cancelSubmit(): void
    {
        $this->confirming = false;
    }

    public function confirmSubmit(SavingTransactionService $svc, JournalEngineService $journalEngine, ParameterService $params, RakJournalBuilder $rak): void
    {
        $this->confirming = false;
        $this->submit($svc, $journalEngine, $params, $rak);
    }

    public function submit(SavingTransactionService $svc, JournalEngineService $journalEngine, ParameterService $params, RakJournalBuilder $rak): void
    {
        $this->reset('statusMessage', 'errorMessage');
        $data = $this->validate($this->rules());

        $account = SavingAccount::query()->with('product')->findOrFail($data['accountId']);
        $amount = Money::add($data['amount'], '0', 2);
        $trxDate = now()->toDateString();
        $actorId = (int) auth()->id();
        $executorBranchId = (int) session(EnsureActiveBranchSelected::SESSION_KEY, $account->branch_id);

        abort_unless($this->hasTellerPermission('teller.transaction.create'), 403);

        if ($executorBranchId !== (int) $account->branch_id) {
            abort_unless($this->hasTellerPermission('teller.interbranch.withdrawal'), 403);
        }

        $idem = 'teller:'.auth()->id().':'.microtime(true);

        try {
            if ($executorBranchId === (int) $account->branch_id) {
                $trxId = $data['type'] === 'DEPOSIT'
                    ? $svc->deposit($account, $amount, $trxDate, $idem, 'TELLER', $account->id, $data['description'], $actorId)
                    : $svc->withdraw($account, $amount, $trxDate, $idem, 'TELLER', $account->id, $data['description'], $actorId);
            } else {
                $trxId = $this->crossBranch($account, $data['type'], $amount, $trxDate, $idem, $data['description'], $actorId, $executorBranchId, $journalEngine, $params, $rak);
            }
            $this->lastTransactionId = $trxId;
            $this->statusMessage = 'Transaksi berhasil.';
            $this->amount = '';
            $this->description = '';
            unset($this->account);
            $this->dispatch('toast', message: 'Transaksi berhasil disimpan.', variant: 'success');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    private function crossBranch(SavingAccount $account, string $type, string $amount, string $trxDate, string $idem, string $desc, int $actorId, int $executorBranchId, JournalEngineService $journalEngine, ParameterService $params, RakJournalBuilder $rak): int
    {
        $existing = DB::table('saving_transactions')->where('idempotency_key', $idem)->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }

        $rakAsset = (int) CoaAccount::query()->where('code', (string) $params->get('accounting.rak_asset_coa_id'))->value('id');
        $rakLiab = (int) CoaAccount::query()->where('code', (string) $params->get('accounting.rak_liability_coa_id'))->value('id');
        $isDeposit = $type === 'DEPOSIT';

        return DB::transaction(function () use ($account, $amount, $trxDate, $idem, $desc, $actorId, $executorBranchId, $journalEngine, $params, $rak, $rakAsset, $rakLiab, $isDeposit): int {
            /** @var SavingAccount $locked */
            $locked = SavingAccount::query()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();
            $product = $locked->product()->firstOrFail();
            $depositCoa = (int) $product->deposit_coa_id;
            $liabilityCoa = (int) $product->liability_coa_id;
            $balance = Money::add((string) $locked->balance, '0', 2);
            $newBalance = $isDeposit ? Money::add($balance, $amount) : Money::sub($balance, $amount);

            if (! $isDeposit) {
                $minBal = $product->akad_type->value === 'WADIAH'
                    ? (string) $params->get('saving.min_balance_wadiah', (int) $locked->branch_id, '0.00')
                    : '0.00';
                if (Money::cmp($newBalance, $minBal) === -1) {
                    throw new \RuntimeException('Saldo tidak mencukupi batas minimum.');
                }
            }

            $locked->update(['balance' => $newBalance]);
            $trxId = (int) DB::table('saving_transactions')->insertGetId([
                'branch_id' => $executorBranchId, 'saving_account_id' => $locked->id, 'trx_date' => $trxDate,
                'type' => $isDeposit ? 'DEPOSIT' : 'WITHDRAWAL', 'amount' => $amount, 'balance_after' => $newBalance,
                'idempotency_key' => $idem, 'reference_type' => 'TELLER', 'reference_id' => $locked->id,
                'description' => $desc, 'created_by' => $actorId, 'created_at' => now(),
            ]);

            if ($isDeposit) {
                $entries = $rak->build($executorBranchId, (int) $locked->branch_id, $amount, $trxDate, 'JV/RAK/TLR/'.$trxId.'/EX', 'JV/RAK/TLR/'.$trxId.'/OW', 'TELLER', $trxId, $desc, $actorId, $depositCoa, $liabilityCoa, $rakAsset, $rakLiab);
                $journalEngine->post($entries['executor']);
                $journalEngine->post($entries['owner']);
            } else {
                $journalEngine->post(new JournalEntry('JV/RAK/TLR/'.$trxId.'/EX', $executorBranchId, $trxDate, 'TELLER', $trxId, $desc, $actorId, [
                    new JournalLine($rakAsset, $amount, '0.00', 'RAK_BRANCH', (int) $locked->branch_id),
                    new JournalLine($depositCoa, '0.00', $amount),
                ]));
                $journalEngine->post(new JournalEntry('JV/RAK/TLR/'.$trxId.'/OW', (int) $locked->branch_id, $trxDate, 'TELLER', $trxId, $desc, $actorId, [
                    new JournalLine($liabilityCoa, $amount, '0.00'),
                    new JournalLine($rakLiab, '0.00', $amount, 'RAK_BRANCH', $executorBranchId),
                ]));
            }

            return $trxId;
        });
    }

    public function render(): View
    {
        return view('livewire.teller.teller-workstation');
    }
}
