<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Support\DbConstraint;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Throwable;

/**
 * Aksi massal (pilih baris → ubah status / hapus) untuk halaman indeks master data.
 *
 * Komponen pemakai wajib mendefinisikan:
 * - bulkModelClass(): class-string<Model>
 * - bulkRowsProperty(): nama computed paginator (mis. 'branches')
 * - bulkLabel(): label tunggal untuk pesan (mis. 'cabang')
 *
 * Modul ledger/parameter/COA sengaja tidak memakai trait ini karena datanya
 * append-only atau berjalan lewat maker-checker, bukan hapus massal.
 */
trait HasBulkActions
{
    /** @var array<int, int|string> */
    public array $selectedIds = [];

    public bool $selectAllOnPage = false;

    /**
     * @return class-string<Model>
     */
    abstract protected function bulkModelClass(): string;

    /**
     * Nama computed property paginator pada komponen.
     */
    abstract protected function bulkRowsProperty(): string;

    /**
     * Label tunggal, huruf kecil (mis. 'cabang', 'produk').
     */
    abstract protected function bulkLabel(): string;

    /**
     * Kolom boolean untuk aksi massal "Aktifkan/Nonaktifkan".
     * Kembalikan null bila modul tidak memiliki status aktif.
     */
    protected function bulkStatusColumn(): ?string
    {
        return null;
    }

    /**
     * Kunci flash message yang sudah dipakai halaman indeks.
     */
    protected function bulkFlashKey(): string
    {
        return 'bulk-status';
    }

    /**
     * Hook opsional untuk membersihkan relasi sebelum model dihapus.
     */
    protected function deleteBulkModel(Model $model): void
    {
        $model->delete();
    }

    /**
     * @return array<int, int>
     */
    #[Computed]
    public function selectedIdList(): array
    {
        return array_values(array_unique(array_map(
            static fn (int|string $id): int => (int) $id,
            $this->selectedIds,
        )));
    }

    #[Computed]
    public function selectedCount(): int
    {
        return count($this->selectedIdList());
    }

    #[Computed]
    public function hasBulkStatus(): bool
    {
        return $this->bulkStatusColumn() !== null;
    }

    #[Computed]
    public function pageSelectableIds(): array
    {
        $rows = $this->{$this->bulkRowsProperty()};

        return $rows->pluck('id')->map(static fn (int|string $id): int => (int) $id)->all();
    }

    public function updatedSelectAllOnPage(bool $value): void
    {
        if (! $value) {
            $this->selectedIds = [];

            return;
        }

        $this->selectedIds = $this->pageSelectableIds();
    }

    public function updatedSelectedIds(): void
    {
        if (! $this->selectAllOnPage) {
            return;
        }

        $pageIds = $this->pageSelectableIds();
        $selected = array_map('intval', $this->selectedIds);

        sort($pageIds);
        sort($selected);

        $this->selectAllOnPage = $pageIds === $selected;
    }

    public function clearSelection(): void
    {
        $this->selectedIds = [];
        $this->selectAllOnPage = false;
        $this->resetErrorBag('bulk');
    }

    public function bulkSetStatus(bool $active): void
    {
        $column = $this->bulkStatusColumn();

        if ($column === null) {
            return;
        }

        $ids = $this->selectedIdList();

        if ($ids === []) {
            return;
        }

        /** @var class-string<Model> $modelClass */
        $modelClass = $this->bulkModelClass();

        $updated = 0;
        $skipped = 0;

        foreach ($modelClass::query()->whereKey($ids)->orderBy('id')->get() as $model) {
            if (! Gate::allows('update', $model)) {
                $skipped++;

                continue;
            }

            try {
                DB::transaction(function () use ($model, $column, $active): void {
                    $model->forceFill([$column => $active])->save();
                });
                $updated++;
            } catch (Throwable $e) {
                report($e);
                $skipped++;
            }
        }

        $state = $active ? 'diaktifkan' : 'dinonaktifkan';
        $message = "{$updated} {$this->bulkLabel()} {$state}.";

        if ($skipped > 0) {
            $message .= " {$skipped} dilewati karena tidak memiliki izin.";
        }

        session()->flash($this->bulkFlashKey(), $message);

        $this->clearSelection();
        unset($this->{$this->bulkRowsProperty()});
    }

    public function bulkDelete(): void
    {
        $ids = $this->selectedIdList();

        if ($ids === []) {
            return;
        }

        /** @var class-string<Model> $modelClass */
        $modelClass = $this->bulkModelClass();

        $deleted = 0;
        $blocked = 0;
        $forbidden = 0;

        foreach ($modelClass::query()->whereKey($ids)->orderBy('id')->get() as $model) {
            if (! Gate::allows('delete', $model)) {
                $forbidden++;

                continue;
            }

            try {
                DB::transaction(fn () => $this->deleteBulkModel($model));
                $deleted++;
            } catch (QueryException $e) {
                if (DbConstraint::isForeignKeyViolation($e)) {
                    $blocked++;

                    continue;
                }

                report($e);
            }
        }

        $message = "{$deleted} {$this->bulkLabel()} dihapus.";

        if ($blocked > 0) {
            $message .= " {$blocked} dilewati karena masih memiliki data terkait.";
        }

        if ($forbidden > 0) {
            $message .= " {$forbidden} dilewati karena tidak memiliki izin.";
        }

        session()->flash($this->bulkFlashKey(), $message);

        $this->clearSelection();
        unset($this->{$this->bulkRowsProperty()});
    }
}
