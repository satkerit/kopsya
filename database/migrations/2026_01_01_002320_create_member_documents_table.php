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
        Schema::create('member_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('document_type', 50);
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('verified_at')->nullable();
            $table->string('status', 20)->default('UPLOADED');
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index(['member_id', 'document_type']);
        });

        DB::statement("ALTER TABLE member_documents ADD CONSTRAINT chk_member_documents_status CHECK (status IN ('UPLOADED','VERIFIED','REJECTED'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('member_documents');
    }
};
