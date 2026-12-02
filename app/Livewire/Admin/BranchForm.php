<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Security\Enums\BranchType;
use App\Domain\Security\Models\Branch;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

final class BranchForm extends Component
{
    public bool $isOpen = false;

    public ?int $branchId = null;

    public string $code = '';

    public string $branchNumericCode = '';

    public string $name = '';

    public string $branchType = 'BRANCH';

    public string $parentId = '';

    public bool $isActive = true;

    #[On('open-branch-form')]
    public function openForm(?int $branchId = null): void
    {
        $this->resetValidation();
        $this->branchId = $branchId;

        if ($branchId !== null) {
            $branch = Branch::query()->findOrFail($branchId);
            $this->authorize('update', $branch);

            $this->code = $branch->code;
            $this->branchNumericCode = (string) ($branch->branch_numeric_code ?? '');
            $this->name = $branch->name;
            $this->branchType = $branch->branch_type->value;
            $this->parentId = $branch->parent_id ? (string) $branch->parent_id : '';
            $this->isActive = (bool) $branch->is_active;
        } else {
            $this->authorize('create', Branch::class);
            $this->code = '';
            $this->branchNumericCode = '';
            $this->name = '';
            $this->branchType = BranchType::BRANCH->value;
            $this->parentId = '';
            $this->isActive = true;
        }

        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetValidation();
    }

    /** @return Collection<int, Branch> */
    #[Computed]
    public function parentOptions(): Collection
    {
        return Branch::query()
            ->when($this->branchId !== null, fn ($q) => $q->whereKeyNot($this->branchId))
            ->orderBy('code')
            ->get(['id', 'code', 'name']);
    }

    public function save(): void
    {
        $this->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('branches', 'code')->ignore($this->branchId)],
            'branchNumericCode' => ['required', 'digits:3', Rule::unique('branches', 'branch_numeric_code')->ignore($this->branchId)],
            'name' => ['required', 'string', 'max:100'],
            'branchType' => ['required', Rule::in(array_column(BranchType::cases(), 'value'))],
            'parentId' => ['nullable', 'integer', 'exists:branches,id', Rule::notIn(array_filter([$this->branchId]))],
            'isActive' => ['boolean'],
        ], [], [
            'code' => 'kode cabang',
            'branchNumericCode' => 'kode numerik cabang',
            'name' => 'nama cabang',
            'branchType' => 'tipe cabang',
            'parentId' => 'induk cabang',
        ]);

        try {
            if ($this->branchId !== null) {
                $branch = Branch::query()->findOrFail($this->branchId);
                $this->authorize('update', $branch);
                $branch->update($this->payload());
                session()->flash('branch-status', "Cabang {$branch->code} - {$branch->name} berhasil diperbarui.");
            } else {
                $this->authorize('create', Branch::class);
                $branch = Branch::query()->create($this->payload());
                session()->flash('branch-status', "Cabang {$branch->code} - {$branch->name} berhasil ditambahkan.");
            }
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                $this->addError('code', 'Kode cabang atau kode numerik sudah digunakan.');
            } else {
                report($e);
                $this->addError('code', 'Gagal menyimpan cabang. Silakan coba lagi.');
            }

            return;
        }

        $this->isOpen = false;
        $this->dispatch('branch-saved');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'code' => $this->code,
            'branch_numeric_code' => $this->branchNumericCode,
            'name' => $this->name,
            'branch_type' => $this->branchType,
            'parent_id' => $this->parentId !== '' ? (int) $this->parentId : null,
            'is_active' => $this->isActive,
        ];
    }

    public function render(): View
    {
        return view('livewire.admin.branch-form', [
            'branchTypes' => BranchType::cases(),
        ]);
    }
}
