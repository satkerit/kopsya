<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent yearly partition maintenance. Run from the scheduler so inserts
 * for a new year never fail on a missing partition (docs/03 §6b).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_ensure_yearly_partitions(p_year INT)
            RETURNS VOID AS $$
            DECLARE
                v_from TEXT := p_year || '-01-01';
                v_to   TEXT := (p_year + 1) || '-01-01';
            BEGIN
                EXECUTE format(
                    'CREATE TABLE IF NOT EXISTS journal_headers_%1$s PARTITION OF journal_headers FOR VALUES FROM (%2$L) TO (%3$L);',
                    p_year, v_from, v_to
                );
                EXECUTE format(
                    'CREATE TABLE IF NOT EXISTS journal_details_%1$s PARTITION OF journal_details FOR VALUES FROM (%2$L) TO (%3$L);',
                    p_year, v_from, v_to
                );
                EXECUTE format(
                    'CREATE TABLE IF NOT EXISTS saving_daily_balances_%1$s PARTITION OF saving_daily_balances FOR VALUES FROM (%2$L) TO (%3$L);',
                    p_year, v_from, v_to
                );
            END;
            $$ LANGUAGE plpgsql
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP FUNCTION IF EXISTS fn_ensure_yearly_partitions(INT)');
    }
};
