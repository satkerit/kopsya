<?php

declare(strict_types=1);

namespace App\Livewire\Accounting;

use App\Domain\Accounting\JournalEngineService;
use App\Domain\Accounting\Repositories\JournalRepository;
use App\Models\User;
use App\Policies\JournalPolicy;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pengajuan Reversal Jurnal')]
final class ReversalRequestForm extends Component
{
    public int $journalId = 0;

    public string $transactionDate = '';

    public string $reason = '';

    public string $approverId = '';

    public bool $confirming = false;

    public function mount(int $journal, string $date): void
    {
        abort_unless(app(JournalPolicy::class)->reverse(auth()->user()), 403);
        $this->journalId = $journal;
        $this->transactionDate = $date;
    }

    #[Computed]
    public function header(): ?object
    {
        return app(JournalRepository::class)->findHeader($this->journalId, $this->transactionDate);
    }

    /** @return Collection<int, User> */
    #[Computed]
    public function approvers(): Collection
    {
        return User::query()->whereKeyNot(auth()->id())->orderBy('name')->get(['id', 'name']);
    }

    public function askConfirmation(): void
    {
        abort_unless(app(JournalPolicy::class)->reverse(auth()->user()), 403);

        $this->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'approverId' => ['required', 'integer', 'different:'.auth()->id()],
        ], [], [
            'reason' => 'alasan reversal',
            'approverId' => 'approver',
        ]);

        $this->confirming = true;
    }

    public function cancelConfirmation(): void
    {
        $this->confirming = false;
    }

    public function submit(JournalEngineService $engine): mixed
    {
        abort_unless(app(JournalPolicy::class)->reverse(auth()->user()), 403);

        $validated = $this->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'approverId' => ['required', 'integer', 'different:'.auth()->id()],
        ], [], [
            'reason' => 'alasan reversal',
            'approverId' => 'approver',
        ]);

        $header = $this->header();
        if ($header === null || (bool) $header->is_reversed) {
            $this->addError('reason', 'Jurnal tidak ditemukan atau sudah dibalik.');
            $this->confirming = false;

            return null;
        }

        $engine->reverseJournal(
            $this->journalId,
            $validated['reason'],
            (int) auth()->id(),
            (int) $validated['approverId'],
        );

        session()->flash('journal-status', 'Jurnal reversal berhasil dibuat.');

        return $this->redirectRoute('accounting.journals', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.accounting.reversal-request-form');
    }
}
