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
        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('cif', 6)->unique();
            $table->text('nik');
            $table->string('nik_hash', 64)->unique();
            $table->string('name', 150);
            $table->string('status', 30);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE members ADD CONSTRAINT chk_members_status CHECK (status IN ('CALON_ANGGOTA','ANGGOTA_PENUH'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
