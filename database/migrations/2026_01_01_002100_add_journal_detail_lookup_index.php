<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Journal detail lookups (reversal, journal drill-down, and the deferred
 * balance trigger in fn_check_journal_balance) filter by header + date, but the
 * only indexes were (coa_id, transaction_date) and the composite primary key.
 * TASK-703 profiling on 1.000.000 detail rows showed a Seq Scan for that
 * predicate; this index removes it. Partitions created later inherit the index
 * from the parent automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE INDEX IF NOT EXISTS idx_jd_header_date ON journal_details (journal_header_id, transaction_date)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_jd_header_date');
    }
};
