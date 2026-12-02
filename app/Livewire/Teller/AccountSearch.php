<?php

declare(strict_types=1);

namespace App\Livewire\Teller;

use App\Livewire\Teller\Concerns\AuthorizesTellerAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class AccountSearch extends Component
{
    use AuthorizesTellerAccess;
    use WithPagination;

    #[Url(as: 'aq', except: '')]
    public string $q = '';

    public function mount(): void
    {
        $this->authorizeTeller(self::TELLER_PERMISSIONS);
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    /** @return LengthAwarePaginator<int, \stdClass> */
    #[Computed]
    public function accounts(): LengthAwarePaginator
    {
        $q = trim($this->q);
        $query = DB::table('saving_accounts as sa')
            ->join('members as m', 'm.id', '=', 'sa.member_id')
            ->join('branches as b', 'b.id', '=', 'sa.branch_id')
            ->join('saving_products as sp', 'sp.id', '=', 'sa.saving_product_id')
            ->select('sa.id', 'sa.account_number', 'sa.balance', 'sa.status', 'sa.branch_id', 'm.name as member_name', 'm.cif', 'b.code as branch_code', 'b.name as branch_name', 'sp.name as product_name');

        if ($q !== '') {
            $query->where(function ($w) use ($q): void {
                $w->where('sa.account_number', 'like', $q.'%')
                    ->orWhere('m.cif', 'like', $q.'%')
                    ->orWhere('m.name', 'like', '%'.$q.'%');
            });
        }

        return $query->orderBy('sa.account_number')->paginate(10);
    }

    public function selectAccount(int $accountId): void
    {
        $this->dispatch('account-selected', accountId: $accountId);
    }

    public function render(): View
    {
        return view('livewire.teller.account-search');
    }
}
