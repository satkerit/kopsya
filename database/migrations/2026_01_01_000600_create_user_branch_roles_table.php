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
        Schema::create('user_branch_roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->boolean('is_default')->default(false);
            $table->date('valid_from')->default(DB::raw('CURRENT_DATE'));
            $table->date('valid_until')->nullable();

            $table->unique(['user_id', 'branch_id', 'role_id']);
            $table->index(['user_id', 'branch_id'], 'idx_ubr_user_branch');
        });

        // The scope-aware RBAC hot path only ever reads assignments that are still open.
        DB::statement(
            'CREATE INDEX idx_ubr_active_assignment ON user_branch_roles (user_id, branch_id)
             WHERE valid_until IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('user_branch_roles');
    }
};
