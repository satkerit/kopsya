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
        Schema::create('coa_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 15)->unique();
            $table->string('name', 150);
            $table->string('category', 30);
            $table->string('normal_balance', 10);
            $table->boolean('is_header')->default(false);
            $table->boolean('is_rak')->default(false);
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement(
            "ALTER TABLE coa_accounts ADD CONSTRAINT chk_coa_accounts_category
             CHECK (category IN ('ASSET', 'LIABILITY', 'TEMPORARY_SYIRKAH', 'EQUITY',
                                 'REVENUE', 'EXPENSE', 'ZAKAT_FUND', 'BENEVOLENT_FUND'))"
        );

        DB::statement(
            "ALTER TABLE coa_accounts ADD CONSTRAINT chk_coa_accounts_normal_balance
             CHECK (normal_balance IN ('DEBIT', 'CREDIT'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('coa_accounts');
    }
};
