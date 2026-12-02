<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saving_products', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('akad_type', 30);
            $table->decimal('nisbah_member', 5, 2)->nullable();
            $table->decimal('nisbah_coop', 5, 2)->nullable();
            $table->foreignId('deposit_coa_id')->constrained('coa_accounts')->restrictOnDelete();
            $table->foreignId('liability_coa_id')->constrained('coa_accounts')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE saving_products ADD CONSTRAINT chk_saving_products_akad CHECK (akad_type IN ('WADIAH','MUDHARABAH_MUTLAQAH','MUDHARABAH_MUQAYYADAH'))");
        DB::statement("ALTER TABLE saving_products ADD CONSTRAINT chk_saving_products_nisbah CHECK ((akad_type = 'WADIAH' AND nisbah_member IS NULL AND nisbah_coop IS NULL) OR (akad_type <> 'WADIAH' AND nisbah_member IS NOT NULL AND nisbah_coop IS NOT NULL AND nisbah_member + nisbah_coop = 100.00))");

        Schema::create('saving_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('saving_product_id')->constrained('saving_products')->restrictOnDelete();
            $table->string('account_number', 30)->unique();
            $table->decimal('balance', 18, 2)->default(0);
            $table->string('status', 20)->default('ACTIVE');
            $table->timestampTz('opened_at')->useCurrent();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE saving_accounts ADD CONSTRAINT chk_saving_accounts_status CHECK (status IN ('ACTIVE','INACTIVE','CLOSED'))");
        DB::statement('ALTER TABLE saving_accounts ADD CONSTRAINT chk_saving_accounts_balance CHECK (balance >= 0)');

        DB::statement(<<<'SQL'
            CREATE TABLE saving_transactions (
                id BIGSERIAL NOT NULL,
                branch_id BIGINT NOT NULL REFERENCES branches(id),
                saving_account_id BIGINT NOT NULL REFERENCES saving_accounts(id),
                trx_date DATE NOT NULL,
                type VARCHAR(20) NOT NULL,
                amount NUMERIC(18,2) NOT NULL,
                balance_after NUMERIC(18,2) NOT NULL,
                idempotency_key VARCHAR(100) NOT NULL,
                reference_type VARCHAR(50) NOT NULL,
                reference_id BIGINT NOT NULL,
                description TEXT NOT NULL,
                created_by BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                PRIMARY KEY (id, trx_date),
                UNIQUE (idempotency_key, trx_date),
                CONSTRAINT chk_saving_trx_type CHECK (type IN ('DEPOSIT','WITHDRAWAL')),
                CONSTRAINT chk_saving_trx_amount CHECK (amount > 0)
            ) PARTITION BY RANGE (trx_date)
        SQL);

        foreach ([2026, 2027] as $year) {
            $from = $year.'-01-01';
            $to = ($year + 1).'-01-01';
            DB::statement(sprintf(
                "CREATE TABLE saving_transactions_%d PARTITION OF saving_transactions FOR VALUES FROM ('%s') TO ('%s')",
                $year, $from, $to
            ));
        }

        DB::statement('CREATE INDEX idx_saving_trx_account_date ON saving_transactions (saving_account_id, trx_date)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS saving_transactions CASCADE');
        Schema::dropIfExists('saving_accounts');
        Schema::dropIfExists('saving_products');
    }
};
