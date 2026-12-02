<?php

declare(strict_types=1);

namespace App\Domain\Financing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $financing_account_id
 * @property int $installment_no
 * @property Carbon $due_date
 * @property string $principal_due
 * @property string $margin_due
 * @property string $principal_paid
 * @property string $margin_paid
 * @property Carbon|null $paid_at
 */
class FinancingSchedule extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['financing_account_id', 'installment_no', 'due_date', 'principal_due', 'margin_due', 'principal_paid', 'margin_paid', 'paid_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'principal_due' => 'decimal:2',
            'margin_due' => 'decimal:2',
            'principal_paid' => 'decimal:2',
            'margin_paid' => 'decimal:2',
            'paid_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<FinancingAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancingAccount::class, 'financing_account_id');
    }
}
