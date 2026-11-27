<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The ledger is range-partitioned by transaction_date and carries composite
 * primary keys, so it is created through raw DDL rather than the schema builder.
 * journal_headers / journal_details are append-only (AGENTS.md §3.A.1); the
 * immutability triggers live in a dedicated migration (TASK-105).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE journal_headers (
                id BIGSERIAL NOT NULL,
                journal_number VARCHAR(35) NOT NULL,
                branch_id BIGINT NOT NULL REFERENCES branches(id),
                transaction_date DATE NOT NULL,
                posting_timestamp TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                reference_type VARCHAR(50) NOT NULL,
                reference_id BIGINT NOT NULL,
                description TEXT NOT NULL,
                total_debit NUMERIC(18,2) NOT NULL,
                total_credit NUMERIC(18,2) NOT NULL,
                is_reversed BOOLEAN NOT NULL DEFAULT FALSE,
                reversed_by_journal_id BIGINT NULL,
                created_by BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                approved_by BIGINT NULL REFERENCES users(id) ON DELETE RESTRICT,
                PRIMARY KEY (id, transaction_date),
                UNIQUE (journal_number, transaction_date),
                CONSTRAINT chk_journal_header_balanced
                    CHECK (total_debit = total_credit AND total_debit > 0),
                CONSTRAINT chk_journal_maker_checker
                    CHECK (approved_by IS NULL OR approved_by <> created_by)
            ) PARTITION BY RANGE (transaction_date)
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE journal_details (
                id BIGSERIAL NOT NULL,
                journal_header_id BIGINT NOT NULL,
                transaction_date DATE NOT NULL,
                coa_id BIGINT NOT NULL REFERENCES coa_accounts(id),
                sub_ledger_type VARCHAR(30) NULL,
                sub_ledger_id BIGINT NULL,
                debit NUMERIC(18,2) NOT NULL DEFAULT 0.00,
                credit NUMERIC(18,2) NOT NULL DEFAULT 0.00,
                line_memo VARCHAR(255) NULL,
                PRIMARY KEY (id, transaction_date),
                CONSTRAINT chk_debit_credit_exclusive
                    CHECK ((debit > 0 AND credit = 0) OR (credit > 0 AND debit = 0)),
                FOREIGN KEY (journal_header_id, transaction_date)
                    REFERENCES journal_headers(id, transaction_date) ON DELETE RESTRICT
            ) PARTITION BY RANGE (transaction_date)
        SQL);

        foreach ([2026, 2027] as $year) {
            $from = $year.'-01-01';
            $to = ($year + 1).'-01-01';

            DB::statement(sprintf(
                'CREATE TABLE journal_headers_%1$d PARTITION OF journal_headers FOR VALUES FROM (%2$s) TO (%3$s)',
                $year,
                "'".$from."'",
                "'".$to."'",
            ));

            DB::statement(sprintf(
                'CREATE TABLE journal_details_%1$d PARTITION OF journal_details FOR VALUES FROM (%2$s) TO (%3$s)',
                $year,
                "'".$from."'",
                "'".$to."'",
            ));
        }

        DB::statement('CREATE INDEX idx_jd_coa_date ON journal_details (coa_id, transaction_date)');
        DB::statement(
            'CREATE INDEX idx_jd_subledger ON journal_details (sub_ledger_type, sub_ledger_id)
             WHERE sub_ledger_id IS NOT NULL'
        );
    }

    public function down(): void
    {
        // Dropping the partitioned parent removes its partitions. Details is
        // dropped first because it references the header.
        DB::statement('DROP TABLE IF EXISTS journal_details CASCADE');
        DB::statement('DROP TABLE IF EXISTS journal_headers CASCADE');
    }
};
