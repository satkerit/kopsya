<?php

declare(strict_types=1);

namespace App\Livewire\Teller;

use App\Livewire\Teller\Concerns\AuthorizesTellerAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Bukti Transaksi')]
final class TransactionSlip extends Component
{
    use AuthorizesTellerAccess;

    public ?int $transactionId = null;

    public ?string $transactionDate = null;

    public function mount(?int $transaction = null, ?string $date = null): void
    {
        $this->authorizeTeller(['teller.slip.view']);
        $this->transactionId = $transaction;
        $this->transactionDate = $date;
    }

    #[Computed]
    public function trx(): ?object
    {
        if (! $this->transactionId) {
            return null;
        }
        $q = DB::table('saving_transactions as st')
            ->join('saving_accounts as sa', 'sa.id', '=', 'st.saving_account_id')
            ->join('members as m', 'm.id', '=', 'sa.member_id')
            ->select('st.*', 'sa.account_number', 'm.name as member_name');
        if ($this->transactionDate) {
            $q->where('st.trx_date', $this->transactionDate);
        }

        return $q->where('st.id', $this->transactionId)->first();
    }

    public function render(): View
    {
        return view('livewire.teller.transaction-slip');
    }
}
