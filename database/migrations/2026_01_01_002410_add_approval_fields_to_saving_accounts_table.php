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
        Schema::table('saving_accounts', function (Blueprint $table): void {
            $table->string('approval_status', 30)->default('APPROVED')->after('status');
            $table->decimal('initial_deposit_amount', 18, 2)->default(0)->after('approval_status');
            $table->foreignId('approved_by')->nullable()->after('opened_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('approved_at')->nullable()->after('approved_by');
            $table->text('rejection_reason')->nullable()->after('approved_at');
        });

        DB::statement("ALTER TABLE saving_accounts ADD CONSTRAINT chk_saving_accounts_approval_status CHECK (approval_status IN ('PENDING_APPROVAL','APPROVED','REJECTED'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE saving_accounts DROP CONSTRAINT IF EXISTS chk_saving_accounts_approval_status');
        Schema::table('saving_accounts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approval_status', 'initial_deposit_amount', 'approved_at', 'rejection_reason']);
        });
    }
};
