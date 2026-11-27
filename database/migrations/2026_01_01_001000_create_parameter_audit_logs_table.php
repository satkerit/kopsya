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
        Schema::create('parameter_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parameter_id')->constrained('system_parameters');
            $table->foreignId('branch_id')->nullable()->constrained('branches');
            $table->text('old_value')->nullable();
            $table->text('new_value');
            $table->text('reason');
            $table->foreignId('changed_by')->constrained('users');
            $table->foreignId('approved_by')->constrained('users');
            $table->ipAddress('ip_address');
            $table->timestampTz('created_at')->useCurrent();
        });

        // PostgreSQL INET validates the address format at the storage boundary.
        DB::statement(
            'ALTER TABLE parameter_audit_logs
             ALTER COLUMN ip_address TYPE inet USING ip_address::inet'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('parameter_audit_logs');
    }
};
