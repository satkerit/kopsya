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
        Schema::create('accounting_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->date('business_date');
            $table->string('status', 25)->default('OPEN');
            $table->timestampTz('eod_completed_at')->nullable();
            $table->timestampTz('eom_completed_at')->nullable();
            $table->timestampTz('eoy_completed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->unique(['branch_id', 'business_date']);
        });

        DB::statement(
            "ALTER TABLE accounting_periods ADD CONSTRAINT chk_accounting_periods_status
             CHECK (status IN ('OPEN', 'CLOSING_IN_PROGRESS', 'CLOSED'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_periods');
    }
};
