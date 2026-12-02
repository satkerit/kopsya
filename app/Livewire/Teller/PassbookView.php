<?php

declare(strict_types=1);

namespace App\Livewire\Teller;

use App\Livewire\Teller\Concerns\AuthorizesTellerAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Passbook')]
final class PassbookView extends Component
{
    use AuthorizesTellerAccess;
    use WithPagination;

    public int $accountId = 0;

    public function mount(int $account): void
    {
        $this->authorizeTeller(['teller.passbook.view']);
        $this->accountId = $account;
    }

    #[Computed]
    public function account(): ?object
    {
        return DB::table('saving_accounts as sa')
            ->join('members as m', 'm.id', '=', 'sa.member_id')
            ->select('sa.*', 'm.name as member_name', 'm.cif')
            ->where('sa.id', $this->accountId)->first();
    }

    /** @return LengthAwarePaginator<int, \stdClass> */
    #[Computed]
    public function transactions(): LengthAwarePaginator
    {
        return DB::table('saving_transactions')
            ->where('saving_account_id', $this->accountId)
            ->orderByDesc('trx_date')->orderByDesc('id')
            ->paginate(20);
    }

    public function render(): View
    {
        return view('livewire.teller.passbook-view');
    }
}
