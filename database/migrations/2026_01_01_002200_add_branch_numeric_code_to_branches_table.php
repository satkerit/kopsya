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
        Schema::table('branches', function (Blueprint $table): void {
            $table->char('branch_numeric_code', 3)->nullable()->after('code');
        });

        DB::statement("UPDATE branches SET branch_numeric_code = LPAD(REGEXP_REPLACE(code, '\\D', '', 'g'), 3, '0') WHERE branch_numeric_code IS NULL AND code ~ '^[0-9]+$'");
        DB::statement('CREATE UNIQUE INDEX branches_branch_numeric_code_unique ON branches (branch_numeric_code) WHERE branch_numeric_code IS NOT NULL');
        DB::statement("ALTER TABLE branches ADD CONSTRAINT chk_branches_branch_numeric_code CHECK (branch_numeric_code IS NULL OR branch_numeric_code ~ '^[0-9]{3}$')");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE branches DROP CONSTRAINT IF EXISTS chk_branches_branch_numeric_code');
        DB::statement('DROP INDEX IF EXISTS branches_branch_numeric_code_unique');

        Schema::table('branches', function (Blueprint $table): void {
            $table->dropColumn('branch_numeric_code');
        });
    }
};
