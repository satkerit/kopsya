<?php

declare(strict_types=1);

namespace App\Livewire\Accounting;

use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Security\Models\Branch;
use App\Policies\JournalPolicy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Buku Besar')]
final class GeneralLedger extends Component
{
    use WithPagination;

    #[Url(as: 'account', except: '')]
    public string $account = '';

    #[Url(as: 'branch', except: '')]
    public string $branch = '';

    #[Url(as: 'date_from', except: '')]
    public string $dateFrom = '';

    #[Url(as: 'date_to', except: '')]
    public string $dateTo = '';

    public function mount(): void
    {
        abort_unless(app(JournalPolicy::class)->viewAny(auth()->user()), 403);
    }

    public function updated(string $name): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('account', 'branch', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    /** @return LengthAwarePaginator<int, \stdClass> */
    #[Computed]
    public function entries(): LengthAwarePaginator
    {
        $query = DB::table('journal_details as jd')
            ->join('journal_headers as jh', fn ($j) => $j->on('jh.id', '=', 'jd.journal_header_id')->on('jh.transaction_date', '=', 'jd.transaction_date'))
            ->join('coa_accounts as ca', 'ca.id', '=', 'jd.coa_id')
            ->join('branches as b', 'b.id', '=', 'jh.branch_id')
            ->select('jd.*', 'jh.journal_number', 'jh.description', 'jh.branch_id', 'ca.code as coa_code', 'ca.name as coa_name', 'b.name as branch_name');

        if ($this->account !== '') {
            $query->where('jd.coa_id', (int) $this->account);
        }
        if ($this->branch !== '') {
            $query->where('jh.branch_id', (int) $this->branch);
        }
        if ($this->dateFrom !== '') {
            $query->whereDate('jd.transaction_date', '>=', $this->dateFrom);
        }
        if ($this->dateTo !== '') {
            $query->whereDate('jd.transaction_date', '<=', $this->dateTo);
        }

        return $query->orderByDesc('jd.transaction_date')->orderByDesc('jd.id')->paginate(20);
    }

    /** @return Collection<int, CoaAccount> */
    #[Computed]
    public function accounts(): Collection
    {
        return CoaAccount::query()->where('is_header', false)->orderBy('code')->get(['id', 'code', 'name']);
    }

    /** @return Collection<int, Branch> */
    #[Computed]
    public function branches(): Collection
    {
        return Branch::query()->orderBy('name')->get(['id', 'code', 'name']);
    }

    public function render(): View
    {
        return view('livewire.accounting.general-ledger');
    }
}
