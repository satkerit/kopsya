<?php

declare(strict_types=1);

namespace App\Livewire\Financing;

use App\Domain\Financing\Models\FinancingProduct;
use App\Livewire\Concerns\HasBulkActions;
use App\Support\DbConstraint;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Produk Pembiayaan')]
final class ProductIndex extends Component
{
    use HasBulkActions;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', FinancingProduct::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[On('financing-product-saved')]
    public function refreshList(): void
    {
        unset($this->products);
    }

    #[Computed]
    public function canManage(): bool
    {
        return Gate::allows('create', FinancingProduct::class);
    }

    protected function bulkModelClass(): string
    {
        return FinancingProduct::class;
    }

    protected function bulkRowsProperty(): string
    {
        return 'products';
    }

    protected function bulkLabel(): string
    {
        return 'produk pembiayaan';
    }

    protected function bulkStatusColumn(): ?string
    {
        return 'is_active';
    }

    protected function bulkFlashKey(): string
    {
        return 'product-status';
    }

    /** @return LengthAwarePaginator<int, FinancingProduct> */
    #[Computed]
    public function products(): LengthAwarePaginator
    {
        $needle = trim($this->search);

        return FinancingProduct::query()
            ->when($needle !== '', fn ($q) => $q->where(
                fn ($inner) => $inner
                    ->whereLike('code', "%{$needle}%")
                    ->orWhereLike('name', "%{$needle}%")
            ))
            ->orderBy('code')
            ->paginate(15);
    }

    public function delete(int $id): void
    {
        $product = FinancingProduct::query()->findOrFail($id);
        $this->authorize('delete', $product);

        try {
            $label = "{$product->code} - {$product->name}";
            DB::transaction(fn () => $product->delete());
            session()->flash('product-status', "Produk pembiayaan {$label} berhasil dihapus.");
        } catch (QueryException $e) {
            if (DbConstraint::isForeignKeyViolation($e)) {
                $this->addError('deletion', 'Produk tidak dapat dihapus karena sudah digunakan oleh akun pembiayaan.');
            } else {
                report($e);
                $this->addError('deletion', 'Gagal menghapus produk pembiayaan. Silakan coba lagi.');
            }
        }

        unset($this->products);
    }

    public function render(): View
    {
        return view('livewire.financing.product-index');
    }
}
