<?php

declare(strict_types=1);

namespace App\Livewire\Financing;

use App\Domain\Financing\Enums\FinancingAkadType;
use App\Domain\Financing\Models\FinancingProduct;
use App\Support\DbConstraint;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

final class ProductForm extends Component
{
    public bool $isOpen = false;

    public ?int $productId = null;

    public string $code = '';

    public string $name = '';

    public string $akadType = '';

    public bool $isActive = true;

    #[On('open-financing-product-form')]
    public function openForm(?int $productId = null): void
    {
        $this->resetValidation();
        $this->productId = $productId;

        if ($productId !== null) {
            $product = FinancingProduct::query()->findOrFail($productId);
            $this->authorize('update', $product);

            $this->code = $product->code;
            $this->name = $product->name;
            $this->akadType = $product->akad_type->value;
            $this->isActive = (bool) $product->is_active;
        } else {
            $this->authorize('create', FinancingProduct::class);

            $this->code = '';
            $this->name = '';
            $this->akadType = FinancingAkadType::MURABAHAH->value;
            $this->isActive = true;
        }

        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('financing_products', 'code')->ignore($this->productId)],
            'name' => ['required', 'string', 'max:100'],
            'akadType' => ['required', Rule::in(array_column(FinancingAkadType::cases(), 'value'))],
            'isActive' => ['boolean'],
        ], [], [
            'code' => 'kode produk',
            'name' => 'nama produk',
            'akadType' => 'jenis akad',
        ]);

        $payload = [
            'code' => trim($this->code),
            'name' => trim($this->name),
            'akad_type' => $this->akadType,
            'is_active' => $this->isActive,
        ];

        try {
            DB::transaction(function () use ($payload): void {
                if ($this->productId !== null) {
                    $product = FinancingProduct::query()->findOrFail($this->productId);
                    $this->authorize('update', $product);

                    if ($product->accounts()->exists() && $product->akad_type->value !== $this->akadType) {
                        $this->addError('akadType', 'Jenis akad tidak dapat diubah karena produk sudah memiliki akun pembiayaan.');

                        throw new \RuntimeException('financing-product-locked');
                    }

                    $product->update($payload);
                    session()->flash('product-status', "Produk pembiayaan {$product->code} diperbarui.");
                } else {
                    $this->authorize('create', FinancingProduct::class);
                    $product = FinancingProduct::query()->create($payload);
                    session()->flash('product-status', "Produk pembiayaan {$product->code} berhasil dibuat.");
                }
            });
        } catch (\RuntimeException) {
            return;
        } catch (QueryException $e) {
            if (DbConstraint::isUniqueViolation($e)) {
                $this->addError('code', 'Kode produk sudah digunakan.');
            } else {
                report($e);
                $this->addError('code', 'Gagal menyimpan produk. Silakan coba lagi.');
            }

            return;
        }

        $this->isOpen = false;
        $this->dispatch('financing-product-saved');
    }

    /** @return array<int, array{value: string, label: string}> */
    #[Computed]
    public function akadOptions(): array
    {
        return array_map(
            fn (FinancingAkadType $type) => ['value' => $type->value, 'label' => str_replace('_', ' ', $type->value)],
            FinancingAkadType::cases(),
        );
    }

    public function render(): View
    {
        return view('livewire.financing.product-form');
    }
}
