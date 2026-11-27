<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Database-level accounting integrity (AGENTS.md §3.A):
 *  - a deferred constraint trigger guarantees every journal balances at COMMIT;
 *  - journal_details is append-only;
 *  - journal_headers may only have its reversal flags updated.
 *
 * Everything is created idempotently (CREATE OR REPLACE + DROP ... IF EXISTS) so
 * the migration can be re-run safely.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_check_journal_balance()
            RETURNS TRIGGER AS $$
            DECLARE
                v_total_debit NUMERIC(18,2);
                v_total_credit NUMERIC(18,2);
            BEGIN
                SELECT COALESCE(SUM(debit), 0), COALESCE(SUM(credit), 0)
                INTO v_total_debit, v_total_credit
                FROM journal_details
                WHERE journal_header_id = NEW.id AND transaction_date = NEW.transaction_date;

                IF v_total_debit <> v_total_credit OR v_total_debit <= 0 THEN
                    RAISE EXCEPTION 'ACCOUNTING_INTEGRITY_ERROR: Jurnal % tidak seimbang (Debit: %, Kredit: %)',
                        NEW.journal_number, v_total_debit, v_total_credit;
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql
        SQL);

        DB::statement('DROP TRIGGER IF EXISTS trg_check_journal_balance ON journal_headers');
        DB::statement(<<<'SQL'
            CREATE CONSTRAINT TRIGGER trg_check_journal_balance
            AFTER INSERT ON journal_headers
            DEFERRABLE INITIALLY DEFERRED
            FOR EACH ROW EXECUTE FUNCTION fn_check_journal_balance()
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_prevent_journal_modification()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'IMMUTABILITY_VIOLATION: Baris jurnal tidak boleh diubah atau dihapus. Gunakan jurnal pembalik (reversal).';
            END;
            $$ LANGUAGE plpgsql
        SQL);

        DB::statement('DROP TRIGGER IF EXISTS trg_immutable_journal_details ON journal_details');
        DB::statement(<<<'SQL'
            CREATE TRIGGER trg_immutable_journal_details
            BEFORE UPDATE OR DELETE ON journal_details
            FOR EACH ROW EXECUTE FUNCTION fn_prevent_journal_modification()
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_restrict_journal_header_update()
            RETURNS TRIGGER AS $$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'IMMUTABILITY_VIOLATION: journal_headers tidak boleh dihapus. Gunakan jurnal pembalik (reversal).';
                END IF;

                IF  NEW.id               IS DISTINCT FROM OLD.id
                 OR NEW.journal_number   IS DISTINCT FROM OLD.journal_number
                 OR NEW.branch_id        IS DISTINCT FROM OLD.branch_id
                 OR NEW.transaction_date IS DISTINCT FROM OLD.transaction_date
                 OR NEW.posting_timestamp IS DISTINCT FROM OLD.posting_timestamp
                 OR NEW.reference_type   IS DISTINCT FROM OLD.reference_type
                 OR NEW.reference_id     IS DISTINCT FROM OLD.reference_id
                 OR NEW.description      IS DISTINCT FROM OLD.description
                 OR NEW.total_debit      IS DISTINCT FROM OLD.total_debit
                 OR NEW.total_credit     IS DISTINCT FROM OLD.total_credit
                 OR NEW.created_by       IS DISTINCT FROM OLD.created_by
                 OR NEW.approved_by      IS DISTINCT FROM OLD.approved_by
                THEN
                    RAISE EXCEPTION 'IMMUTABILITY_VIOLATION: Hanya kolom is_reversed/reversed_by_journal_id yang boleh diubah pada journal_headers.';
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql
        SQL);

        DB::statement('DROP TRIGGER IF EXISTS trg_restrict_journal_header_update ON journal_headers');
        DB::statement(<<<'SQL'
            CREATE TRIGGER trg_restrict_journal_header_update
            BEFORE UPDATE OR DELETE ON journal_headers
            FOR EACH ROW EXECUTE FUNCTION fn_restrict_journal_header_update()
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS trg_check_journal_balance ON journal_headers');
        DB::statement('DROP TRIGGER IF EXISTS trg_immutable_journal_details ON journal_details');
        DB::statement('DROP TRIGGER IF EXISTS trg_restrict_journal_header_update ON journal_headers');

        DB::statement('DROP FUNCTION IF EXISTS fn_check_journal_balance()');
        DB::statement('DROP FUNCTION IF EXISTS fn_prevent_journal_modification()');
        DB::statement('DROP FUNCTION IF EXISTS fn_restrict_journal_header_update()');
    }
};
