<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Daily deposit snapshots backing Average Daily Balance profit distribution.
 * Range-partitioned by balance_date; integrity of saving_account_id/product_id
 * is enforced in the application layer (docs/03 §6).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE saving_daily_balances (
                id BIGSERIAL NOT NULL,
                saving_account_id BIGINT NOT NULL,
                branch_id BIGINT NOT NULL REFERENCES branches(id) ON DELETE RESTRICT,
                product_id BIGINT NOT NULL,
                balance_date DATE NOT NULL,
                eod_balance NUMERIC(18,2) NOT NULL,
                nisbah_member NUMERIC(5,2) NULL,
                nisbah_coop NUMERIC(5,2) NULL,
                PRIMARY KEY (id, balance_date),
                UNIQUE (saving_account_id, balance_date),
                CONSTRAINT chk_nisbah_pair CHECK (
                    (nisbah_member IS NULL AND nisbah_coop IS NULL)
                    OR (nisbah_member IS NOT NULL AND nisbah_coop IS NOT NULL
                        AND nisbah_member + nisbah_coop = 100.00)
                )
            ) PARTITION BY RANGE (balance_date)
        SQL);

        foreach ([2026, 2027] as $year) {
            DB::statement(sprintf(
                'CREATE TABLE saving_daily_balances_%1$d PARTITION OF saving_daily_balances FOR VALUES FROM (%2$s) TO (%3$s)',
                $year,
                "'".$year.'-01-01'."'",
                "'".($year + 1).'-01-01'."'",
            ));
        }
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS saving_daily_balances CASCADE');
    }
};
