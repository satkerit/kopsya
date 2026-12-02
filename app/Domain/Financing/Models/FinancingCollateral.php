<?php

declare(strict_types=1);

namespace App\Domain\Financing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancingCollateral extends Model
{
    /** @var list<string> */
    protected $fillable = ['financing_account_id', 'type', 'description', 'estimated_value'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['estimated_value' => 'decimal:2'];
    }

    /** @return BelongsTo<FinancingAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancingAccount::class, 'financing_account_id');
    }
}
