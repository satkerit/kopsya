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
        Schema::create('financing_products', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('akad_type', 30);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE financing_products ADD CONSTRAINT chk_financing_products_akad CHECK (akad_type IN ('MURABAHAH','MUDHARABAH','MUSYARAKAH','MMQ','QARDH','RAHN','IMBT'))");

        Schema::create('financing_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('financing_product_id')->constrained('financing_products')->restrictOnDelete();
            $table->string('account_number', 30)->unique();
            $table->string('akad_type', 30);
            $table->string('status', 30)->default('SUBMITTED');
            $table->decimal('principal_amount', 18, 2);
            $table->decimal('margin_amount', 18, 2)->default(0);
            $table->decimal('selling_price', 18, 2)->default(0);
            $table->decimal('outstanding_principal', 18, 2)->default(0);
            $table->decimal('outstanding_margin', 18, 2)->default(0);
            $table->unsignedSmallInteger('tenor_months');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('disbursed_at')->nullable();
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE financing_accounts ADD CONSTRAINT chk_financing_accounts_akad CHECK (akad_type IN ('MURABAHAH','MUDHARABAH','MUSYARAKAH','MMQ','QARDH','RAHN','IMBT'))");
        DB::statement("ALTER TABLE financing_accounts ADD CONSTRAINT chk_financing_accounts_status CHECK (status IN ('SUBMITTED','APPROVED','ACTIVE','SETTLED','WRITTEN_OFF'))");

        Schema::create('financing_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('financing_account_id')->constrained('financing_accounts')->cascadeOnDelete();
            $table->unsignedSmallInteger('installment_no');
            $table->date('due_date');
            $table->decimal('principal_due', 18, 2);
            $table->decimal('margin_due', 18, 2)->default(0);
            $table->decimal('principal_paid', 18, 2)->default(0);
            $table->decimal('margin_paid', 18, 2)->default(0);
            $table->timestampTz('paid_at')->nullable();
            $table->unique(['financing_account_id', 'installment_no']);
        });

        Schema::create('financing_collaterals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('financing_account_id')->constrained('financing_accounts')->restrictOnDelete();
            $table->string('type', 50);
            $table->string('description', 255);
            $table->decimal('estimated_value', 18, 2);
            $table->timestampsTz();
        });

        Schema::create('financing_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('financing_account_id')->constrained('financing_accounts')->restrictOnDelete();
            $table->date('trx_date');
            $table->string('type', 30);
            $table->decimal('amount', 18, 2);
            $table->decimal('principal_amount', 18, 2)->default(0);
            $table->decimal('margin_amount', 18, 2)->default(0);
            $table->decimal('tazir_amount', 18, 2)->default(0);
            $table->string('idempotency_key', 100)->unique();
            $table->string('description', 255);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financing_transactions');
        Schema::dropIfExists('financing_collaterals');
        Schema::dropIfExists('financing_schedules');
        Schema::dropIfExists('financing_accounts');
        Schema::dropIfExists('financing_products');
    }
};
