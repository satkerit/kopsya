<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Repositories;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The only sanctioned gateway to the ledger tables.
 *
 * Eloquent is deliberately not used here: `journal_headers` / `journal_details`
 * are append-only with composite keys, so all access goes through the query
 * builder (AGENTS.md §3.A.1, docs/06 rules/eloquent.md). Corrections are made by
 * inserting a reversal journal, never by mutating a posted row.
 */
final class JournalRepository
{
    private function headers(): Builder
    {
        return DB::table('journal_headers');
    }

    private function details(): Builder
    {
        return DB::table('journal_details');
    }

    /**
     * Persist a journal header and return its generated identifier.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createHeader(array $attributes): int
    {
        return (int) $this->headers()->insertGetId($attributes);
    }

    /**
     * Persist the journal lines. The deferred balance trigger validates the
     * total when the surrounding transaction commits.
     *
     * @param  list<array<string, mixed>>  $lines
     */
    public function createDetails(array $lines): void
    {
        $this->details()->insert($lines);
    }

    public function findHeader(int $id, string $transactionDate): ?object
    {
        return $this->headers()
            ->where('id', $id)
            ->where('transaction_date', $transactionDate)
            ->first();
    }

    public function findHeaderById(int $id): ?object
    {
        return $this->headers()->where('id', $id)->first();
    }

    /**
     * @return Collection<int, \stdClass>
     */
    public function detailsFor(int $headerId, string $transactionDate): Collection
    {
        return $this->details()
            ->where('journal_header_id', $headerId)
            ->where('transaction_date', $transactionDate)
            ->orderBy('id')
            ->get();
    }

    /**
     * Flag an existing journal as reversed. This is the only permitted UPDATE
     * on journal_headers (enforced by trg_restrict_journal_header_update).
     */
    public function markReversed(int $id, string $transactionDate, int $reversalHeaderId): void
    {
        $this->headers()
            ->where('id', $id)
            ->where('transaction_date', $transactionDate)
            ->update([
                'is_reversed' => true,
                'reversed_by_journal_id' => $reversalHeaderId,
            ]);
    }
}
