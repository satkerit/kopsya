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
        Schema::create('member_individual_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->unique()->constrained('members')->cascadeOnDelete();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 10)->nullable();
            $table->text('mother_maiden_name')->nullable();
            $table->string('marital_status', 20)->nullable();
            $table->string('spouse_name', 150)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('employer_name', 150)->nullable();
            $table->string('business_name', 150)->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE member_individual_profiles ADD CONSTRAINT chk_mip_gender CHECK (gender IS NULL OR gender IN ('MALE','FEMALE'))");
        DB::statement("ALTER TABLE member_individual_profiles ADD CONSTRAINT chk_mip_marital_status CHECK (marital_status IS NULL OR marital_status IN ('SINGLE','MARRIED','DIVORCED','WIDOWED'))");

        Schema::create('member_legal_entity_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->unique()->constrained('members')->cascadeOnDelete();
            $table->string('legal_entity_name', 150)->nullable();
            $table->string('legal_entity_type', 30)->nullable();
            $table->date('establishment_date')->nullable();
            $table->string('establishment_deed_number', 100)->nullable();
            $table->string('legal_approval_number', 100)->nullable();
            $table->string('nib', 50)->nullable();
            $table->string('business_sector', 100)->nullable();
            $table->string('business_activity', 150)->nullable();
            $table->string('authorized_person_name', 150)->nullable();
            $table->text('authorized_person_nik')->nullable();
            $table->string('authorized_person_nik_hash', 64)->nullable();
            $table->string('authorized_person_position', 100)->nullable();
            $table->text('authorized_person_phone')->nullable();
            $table->string('beneficial_owner_name', 150)->nullable();
            $table->text('beneficial_owner_id')->nullable();
            $table->string('beneficial_owner_id_hash', 64)->nullable();
            $table->string('beneficial_owner_relation', 100)->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE member_legal_entity_profiles ADD CONSTRAINT chk_mlep_entity_type CHECK (legal_entity_type IS NULL OR legal_entity_type IN ('PT','CV','KOPERASI','YAYASAN','FIRMA','PERUM','PERSERO','LAINNYA'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('member_legal_entity_profiles');
        Schema::dropIfExists('member_individual_profiles');
    }
};
