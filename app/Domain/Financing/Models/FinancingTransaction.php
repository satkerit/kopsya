<?php

declare(strict_types=1);

namespace App\Domain\Financing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancingTransaction extends Model
{
    /** @var list<string> */
    protected $fillable = ['financing_account_id', 'trx_date', 'type', 'amount', 'principal_amount', 'margin_amount', 'tazir_amount', 'idempotency_key', 'description', 'created_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'trx_date' => 'date',
            'amount' => 'decimal:2',
            'principal_amount' => 'decimal:2',
            'margin_amount' => 'decimal:2',
            'tazir_amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<FinancingAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancingAccount::class, 'financing_account_id');
    }
}
