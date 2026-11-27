<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->decimal('max_approval_limit', 18, 2)->default('0.00');
            $table->boolean('is_system_locked')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
