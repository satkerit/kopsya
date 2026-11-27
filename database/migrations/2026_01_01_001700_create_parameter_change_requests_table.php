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
        Schema::create('parameter_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parameter_id')->constrained('system_parameters')->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->text('requested_value');
            $table->text('reason');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('requested_at')->useCurrent();
            $table->string('status', 20)->default('PENDING');
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->index(['status', 'requested_at']);
            $table->index(['parameter_id', 'branch_id']);
        });

        DB::statement(
            "ALTER TABLE parameter_change_requests ADD CONSTRAINT chk_parameter_change_requests_status
             CHECK (status IN ('PENDING', 'APPROVED', 'REJECTED'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('parameter_change_requests');
    }
};
