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
        Schema::table('saving_accounts', function (Blueprint $table): void {
            $table->unsignedSmallInteger('term_months')->nullable()->after('opened_at');
            $table->date('maturity_date')->nullable()->after('term_months');
            $table->string('bilyet_number', 40)->nullable()->after('maturity_date');
            $table->string('aro_mode', 20)->nullable()->after('bilyet_number');
            $table->foreignId('opened_by')->nullable()->after('aro_mode')->constrained('users')->restrictOnDelete();
        });

        DB::statement('CREATE UNIQUE INDEX saving_accounts_bilyet_number_unique ON saving_accounts (bilyet_number) WHERE bilyet_number IS NOT NULL');
        DB::statement("ALTER TABLE saving_accounts ADD CONSTRAINT chk_saving_accounts_aro_mode CHECK (aro_mode IS NULL OR aro_mode IN ('NON_ARO','ARO_POKOK','ARO_POKOK_BUNGA'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE saving_accounts DROP CONSTRAINT IF EXISTS chk_saving_accounts_aro_mode');
        DB::statement('DROP INDEX IF EXISTS saving_accounts_bilyet_number_unique');

        Schema::table('saving_accounts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('opened_by');
            $table->dropColumn(['term_months', 'maturity_date', 'bilyet_number', 'aro_mode']);
        });
    }
};
