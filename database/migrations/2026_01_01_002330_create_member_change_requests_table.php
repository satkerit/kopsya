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
        Schema::create('member_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('request_type', 20)->default('UPDATE');
            $table->jsonb('before_data')->nullable();
            $table->jsonb('after_data');
            $table->text('reason')->nullable();
            $table->string('status', 30)->default('PENDING_APPROVAL');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('requested_at')->useCurrent();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->index(['member_id', 'status']);
        });

        DB::statement("ALTER TABLE member_change_requests ADD CONSTRAINT chk_mcr_type CHECK (request_type IN ('CREATE','UPDATE'))");
        DB::statement("ALTER TABLE member_change_requests ADD CONSTRAINT chk_mcr_status CHECK (status IN ('PENDING_APPROVAL','APPROVED','REJECTED'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('member_change_requests');
    }
};
