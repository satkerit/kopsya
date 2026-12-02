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
#[Title('Jurnal Umum')]
final class JournalIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(as: 'date', except: '')]
    public string $date = '';

    #[Url(as: 'branch', except: '')]
    public string $branch = '';

    #[Url(as: 'account', except: '')]
    public string $account = '';

    public function mount(): void
    {
        abort_unless(app(JournalPolicy::class)->viewAny(auth()->user()), 403);
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedDate(): void
    {
        $this->resetPage();
    }

    public function updatedBranch(): void
    {
        $this->resetPage();
    }

    public function updatedAccount(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('q', 'date', 'branch', 'account');
        $this->resetPage();
    }

    /** @return LengthAwarePaginator<int, \stdClass> */
    #[Computed]
    public function journals(): LengthAwarePaginator
    {
        $query = DB::table('journal_headers as jh')
            ->join('branches as b', 'b.id', '=', 'jh.branch_id')
            ->select('jh.*', 'b.name as branch_name', 'b.code as branch_code');

        $q = trim($this->q);
        if ($q !== '') {
            $query->where('jh.journal_number', 'like', '%'.$q.'%');
        }
        if ($this->date !== '') {
            $query->whereDate('jh.transaction_date', $this->date);
        }
        if ($this->branch !== '') {
            $query->where('jh.branch_id', (int) $this->branch);
        }
        if ($this->account !== '') {
            $query->whereExists(fn ($sub) => $sub->from('journal_details as jd')
                ->whereColumn('jd.journal_header_id', 'jh.id')
                ->whereColumn('jd.transaction_date', 'jh.transaction_date')
                ->where('jd.coa_id', (int) $this->account));
        }

        return $query->orderByDesc('jh.transaction_date')->orderByDesc('jh.id')->paginate(15);
    }

    /** @return Collection<int, Branch> */
    #[Computed]
    public function branches(): Collection
    {
        return Branch::query()->orderBy('name')->get(['id', 'code', 'name']);
    }

    /** @return Collection<int, CoaAccount> */
    #[Computed]
    public function accounts(): Collection
    {
        return CoaAccount::query()->where('is_header', false)->orderBy('code')->get(['id', 'code', 'name']);
    }

    #[Computed]
    public function canReverse(): bool
    {
        return app(JournalPolicy::class)->reverse(auth()->user());
    }

    public function render(): View
    {
        return view('livewire.accounting.journal-index');
    }
}
