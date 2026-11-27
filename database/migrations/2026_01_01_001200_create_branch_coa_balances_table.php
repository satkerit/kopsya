<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_coa_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('coa_id')->constrained('coa_accounts')->restrictOnDelete();
            $table->date('period_date');
            $table->decimal('opening_balance', 18, 2)->default('0.00');
            $table->decimal('debit_mutation', 18, 2)->default('0.00');
            $table->decimal('credit_mutation', 18, 2)->default('0.00');
            $table->decimal('closing_balance', 18, 2)->default('0.00');

            $table->unique(['branch_id', 'coa_id', 'period_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_coa_balances');
    }
};
