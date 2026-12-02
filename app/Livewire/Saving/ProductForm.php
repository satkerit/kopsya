<?php

declare(strict_types=1);

namespace App\Livewire\Saving;

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Saving\Enums\SavingAkadType;
use App\Domain\Saving\Models\SavingProduct;
use App\Support\DbConstraint;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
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

    public string $nisbahMember = '';

    public string $nisbahCoop = '';

    public string $depositCoaId = '';

    public string $liabilityCoaId = '';

    public bool $isActive = true;

    #[On('open-saving-product-form')]
    public function openForm(?int $productId = null): void
    {
        $this->resetValidation();
        $this->productId = $productId;

        if ($productId !== null) {
            $product = SavingProduct::query()->findOrFail($productId);
            $this->authorize('update', $product);

            $this->code = $product->code;
            $this->name = $product->name;
            $this->akadType = $product->akad_type->value;
            $this->nisbahMember = (string) ($product->nisbah_member ?? '');
            $this->nisbahCoop = (string) ($product->nisbah_coop ?? '');
            $this->depositCoaId = (string) $product->deposit_coa_id;
            $this->liabilityCoaId = (string) $product->liability_coa_id;
            $this->isActive = (bool) $product->is_active;
        } else {
            $this->authorize('create', SavingProduct::class);

            $this->code = '';
            $this->name = '';
            $this->akadType = SavingAkadType::WADIAH->value;
            $this->nisbahMember = '';
            $this->nisbahCoop = '';
            $this->depositCoaId = '';
            $this->liabilityCoaId = '';
            $this->isActive = true;
        }

        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetValidation();
    }

    /** @return Collection<int, CoaAccount> */
    #[Computed]
    public function depositCoaOptions(): Collection
    {
        return CoaAccount::query()
            ->where('is_header', false)
            ->where('category', CoaCategory::ASSET->value)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);
    }

    /** @return Collection<int, CoaAccount> */
    #[Computed]
    public function liabilityCoaOptions(): Collection
    {
        return CoaAccount::query()
            ->where('is_header', false)
            ->whereIn('category', [CoaCategory::LIABILITY->value, CoaCategory::TEMPORARY_SYIRKAH->value])
            ->orderBy('code')
            ->get(['id', 'code', 'name']);
    }

    public function save(): void
    {
        $isWadiah = $this->akadType === SavingAkadType::WADIAH->value;

        $rules = [
            'code' => ['required', 'string', 'max:20', Rule::unique('saving_products', 'code')->ignore($this->productId)],
            'name' => ['required', 'string', 'max:100'],
            'akadType' => ['required', Rule::in(array_column(SavingAkadType::cases(), 'value'))],
            'depositCoaId' => [
                'required',
                'integer',
                Rule::exists('coa_accounts', 'id')->where(fn ($q) => $q->where('is_header', false)->where('category', CoaCategory::ASSET->value)),
            ],
            'liabilityCoaId' => [
                'required',
                'integer',
                Rule::exists('coa_accounts', 'id')->where(fn ($q) => $q->where('is_header', false)->whereIn('category', [CoaCategory::LIABILITY->value, CoaCategory::TEMPORARY_SYIRKAH->value])),
            ],
            'isActive' => ['boolean'],
        ];

        if ($isWadiah) {
            $rules['nisbahMember'] = ['nullable', 'in:'];
            $rules['nisbahCoop'] = ['nullable', 'in:'];
        } else {
            $rules['nisbahMember'] = ['required', 'regex:/^\d+(\.\d{1,2})?$/'];
            $rules['nisbahCoop'] = ['required', 'regex:/^\d+(\.\d{1,2})?$/'];
        }

        $this->validate($rules, [], [
            'code' => 'kode produk',
            'name' => 'nama produk',
            'akadType' => 'jenis akad',
            'nisbahMember' => 'nisbah anggota',
            'nisbahCoop' => 'nisbah koperasi',
            'depositCoaId' => 'COA setoran',
            'liabilityCoaId' => 'COA kewajiban',
        ]);

        if (! $isWadiah) {
            $total = bcadd((string) $this->nisbahMember, (string) $this->nisbahCoop, 2);
            if (bccomp($total, '100.00', 2) !== 0) {
                $this->addError('nisbahMember', 'Total nisbah anggota + koperasi harus 100.00%.');

                return;
            }
        }

        $payload = [
            'code' => trim($this->code),
            'name' => trim($this->name),
            'akad_type' => $this->akadType,
            'nisbah_member' => $isWadiah ? null : $this->nisbahMember,
            'nisbah_coop' => $isWadiah ? null : $this->nisbahCoop,
            'deposit_coa_id' => (int) $this->depositCoaId,
            'liability_coa_id' => (int) $this->liabilityCoaId,
            'is_active' => $this->isActive,
        ];

        try {
            DB::transaction(function () use ($payload): void {
                if ($this->productId !== null) {
                    $product = SavingProduct::query()->findOrFail($this->productId);
                    $this->authorize('update', $product);

                    $normalize = static fn (?string $value): ?string => $value === null ? null : bcadd($value, '0', 2);
                    $existingNisbahMember = $normalize($product->nisbah_member === null ? null : (string) $product->nisbah_member);
                    $existingNisbahCoop = $normalize($product->nisbah_coop === null ? null : (string) $product->nisbah_coop);
                    $newNisbahMember = $normalize($payload['nisbah_member']);
                    $newNisbahCoop = $normalize($payload['nisbah_coop']);

                    if ($product->accounts()->exists()
                        && ($product->akad_type->value !== $this->akadType
                            || $existingNisbahMember !== $newNisbahMember
                            || $existingNisbahCoop !== $newNisbahCoop)) {
                        $this->addError('akadType', 'Jenis akad dan nisbah tidak dapat diubah karena produk sudah memiliki rekening.');

                        throw new \RuntimeException('saving-product-locked');
                    }

                    $product->update($payload);
                    session()->flash('product-status', "Produk simpanan {$product->code} diperbarui.");
                } else {
                    $this->authorize('create', SavingProduct::class);
                    $product = SavingProduct::query()->create($payload);
                    session()->flash('product-status', "Produk simpanan {$product->code} berhasil dibuat.");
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
        $this->dispatch('saving-product-saved');
    }

    /** @return array<int, array{value: string, label: string}> */
    #[Computed]
    public function akadOptions(): array
    {
        return array_map(
            fn (SavingAkadType $type) => ['value' => $type->value, 'label' => str_replace('_', ' ', $type->value)],
            SavingAkadType::cases(),
        );
    }

    public function render(): View
    {
        return view('livewire.saving.product-form');
    }
}
