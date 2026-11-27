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
        Schema::create('system_parameters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('parameter_groups')->restrictOnDelete();
            $table->string('param_key', 100)->unique();
            $table->string('label', 150);
            $table->text('description')->nullable();
            $table->string('data_type', 20);
            $table->text('default_value');
            $table->text('current_value');
            $table->string('validation_rule', 255)->nullable();
            $table->boolean('is_branch_overridable')->default(false);
            $table->boolean('requires_maker_checker')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestampTz('updated_at')->useCurrent();
        });

        DB::statement(
            "ALTER TABLE system_parameters ADD CONSTRAINT chk_system_parameters_data_type
             CHECK (data_type IN ('STRING', 'INTEGER', 'DECIMAL', 'BOOLEAN', 'JSON', 'COA_ID'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('system_parameters');
    }
};
