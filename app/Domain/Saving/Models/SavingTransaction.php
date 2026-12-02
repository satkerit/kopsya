<?php

declare(strict_types=1);

namespace App\Domain\Saving\Models;

use App\Domain\Saving\Enums\SavingTransactionType;
use Illuminate\Database\Eloquent\Model;

/**
 * Partitioned by trx_date (composite PK id,trx_date). Eloquent access is limited;
 * service layer uses DB/this model carefully for reads.
 */
class SavingTransaction extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'saving_transactions';

    /** @var list<string> */
    protected $fillable = [
        'branch_id', 'saving_account_id', 'trx_date', 'type', 'amount',
        'balance_after', 'idempotency_key', 'reference_type', 'reference_id',
        'description', 'created_by', 'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'trx_date' => 'date',
            'type' => SavingTransactionType::class,
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'created_at' => 'immutable_datetime',
        ];
    }
}
