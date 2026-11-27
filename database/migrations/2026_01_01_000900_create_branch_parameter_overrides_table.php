<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_parameter_overrides', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('parameter_id')->constrained('system_parameters')->cascadeOnDelete();
            $table->text('override_value');
            $table->foreignId('approved_by')->constrained('users');
            $table->timestampTz('updated_at')->useCurrent();

            $table->unique(['branch_id', 'parameter_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_parameter_overrides');
    }
};
