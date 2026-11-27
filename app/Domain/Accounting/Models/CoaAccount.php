<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Models;

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use Carbon\CarbonImmutable;
use Database\Factories\CoaAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A single account in the 7-digit chart of accounts (docs/02). Header accounts
 * (is_header) group postable children; the two RAK clearing accounts are flagged
 * with is_rak so the inter-branch engine can resolve them.
 *
 * @property CoaCategory $category
 * @property NormalBalance $normal_balance
 * @property CarbonImmutable $created_at
 */
class CoaAccount extends Model
{
    /** @use HasFactory<CoaAccountFactory> */
    use HasFactory;

    /** The table records only a creation timestamp. */
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['code', 'name', 'category', 'normal_balance', 'is_header', 'is_rak'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => CoaCategory::class,
            'normal_balance' => NormalBalance::class,
            'is_header' => 'boolean',
            'is_rak' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): CoaAccountFactory
    {
        return CoaAccountFactory::new();
    }
}
