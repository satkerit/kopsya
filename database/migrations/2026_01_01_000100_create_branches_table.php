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
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->foreignId('parent_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('branch_type', 20);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement(
            "ALTER TABLE branches ADD CONSTRAINT chk_branches_branch_type
             CHECK (branch_type IN ('HEAD_OFFICE', 'BRANCH', 'SUB_BRANCH'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
