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
        Schema::table('members', function (Blueprint $table): void {
            $table->string('member_type', 20)->default('INDIVIDUAL')->after('branch_id');
            $table->string('approval_status', 30)->default('APPROVED')->after('status');
            $table->string('legacy_cif', 20)->nullable()->after('cif');
            $table->text('identity_number')->nullable()->after('nik_hash');
            $table->string('identity_number_hash', 64)->nullable()->after('identity_number');
            $table->string('identity_type', 20)->nullable()->after('identity_number_hash');
            $table->date('identity_expiry_date')->nullable()->after('identity_type');
            $table->boolean('identity_lifetime')->default(false)->after('identity_expiry_date');
            $table->string('nationality', 3)->default('IDN')->after('identity_lifetime');
            $table->text('email')->nullable()->after('name');
            $table->string('email_hash', 64)->nullable()->after('email');
            $table->text('phone_primary')->nullable()->after('email_hash');
            $table->string('phone_primary_hash', 64)->nullable()->after('phone_primary');
            $table->text('address_legal')->nullable()->after('phone_primary_hash');
            $table->string('city', 100)->nullable()->after('address_legal');
            $table->string('province', 100)->nullable()->after('city');
            $table->string('postal_code', 10)->nullable()->after('province');
            $table->text('address_domicile')->nullable()->after('postal_code');
            $table->string('domicile_city', 100)->nullable()->after('address_domicile');
            $table->string('domicile_province', 100)->nullable()->after('domicile_city');
            $table->string('domicile_postal_code', 10)->nullable()->after('domicile_province');
            $table->text('npwp')->nullable()->after('domicile_postal_code');
            $table->string('npwp_hash', 64)->nullable()->after('npwp');
            $table->string('religion', 30)->nullable()->after('npwp_hash');
            $table->boolean('is_pep')->default(false)->after('religion');
            $table->string('pep_relation', 30)->nullable()->after('is_pep');
            $table->string('pep_position', 150)->nullable()->after('pep_relation');
            $table->string('source_of_fund', 50)->nullable()->after('pep_position');
            $table->string('purpose_of_relationship', 50)->nullable()->after('source_of_fund');
            $table->string('income_range', 30)->nullable()->after('purpose_of_relationship');
            $table->date('join_date')->nullable()->after('income_range');
            $table->foreignId('submitted_by')->nullable()->after('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('approved_at')->nullable()->after('approved_by');
            $table->text('rejection_reason')->nullable()->after('approved_at');
            $table->foreignId('updated_by')->nullable()->after('rejection_reason')->constrained('users')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE members ALTER COLUMN cif TYPE VARCHAR(8)');
        DB::statement("ALTER TABLE members ADD CONSTRAINT chk_members_member_type CHECK (member_type IN ('INDIVIDUAL','LEGAL_ENTITY'))");
        DB::statement("ALTER TABLE members ADD CONSTRAINT chk_members_approval_status CHECK (approval_status IN ('DRAFT','PENDING_APPROVAL','APPROVED','REJECTED'))");
        DB::statement("ALTER TABLE members ADD CONSTRAINT chk_members_identity_type CHECK (identity_type IS NULL OR identity_type IN ('E_KTP','KTP','PASPOR','KITAS','KITAP'))");
        DB::statement("ALTER TABLE members ADD CONSTRAINT chk_members_religion CHECK (religion IS NULL OR religion IN ('ISLAM','KRISTEN','KATOLIK','HINDU','BUDDHA','KHONGHUCU','LAINNYA'))");
        DB::statement('CREATE INDEX members_branch_status_approval_idx ON members (branch_id, status, approval_status)');
        DB::statement('CREATE INDEX members_member_type_idx ON members (member_type)');
        DB::statement('CREATE UNIQUE INDEX members_identity_number_hash_unique ON members (identity_number_hash) WHERE identity_number_hash IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX members_npwp_hash_unique ON members (npwp_hash) WHERE npwp_hash IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS members_npwp_hash_unique');
        DB::statement('DROP INDEX IF EXISTS members_identity_number_hash_unique');
        DB::statement('DROP INDEX IF EXISTS members_member_type_idx');
        DB::statement('DROP INDEX IF EXISTS members_branch_status_approval_idx');
        DB::statement('ALTER TABLE members DROP CONSTRAINT IF EXISTS chk_members_religion');
        DB::statement('ALTER TABLE members DROP CONSTRAINT IF EXISTS chk_members_identity_type');
        DB::statement('ALTER TABLE members DROP CONSTRAINT IF EXISTS chk_members_approval_status');
        DB::statement('ALTER TABLE members DROP CONSTRAINT IF EXISTS chk_members_member_type');
        DB::statement('ALTER TABLE members ALTER COLUMN cif TYPE VARCHAR(6)');

        Schema::table('members', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropColumn([
                'member_type', 'approval_status', 'legacy_cif', 'identity_number', 'identity_number_hash',
                'identity_type', 'identity_expiry_date', 'identity_lifetime', 'nationality',
                'email', 'email_hash', 'phone_primary', 'phone_primary_hash',
                'address_legal', 'city', 'province', 'postal_code',
                'address_domicile', 'domicile_city', 'domicile_province', 'domicile_postal_code',
                'npwp', 'npwp_hash', 'religion',
                'is_pep', 'pep_relation', 'pep_position', 'source_of_fund', 'purpose_of_relationship',
                'income_range', 'join_date', 'approved_at', 'rejection_reason',
            ]);
        });
    }
};
