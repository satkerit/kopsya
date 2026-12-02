<?php

declare(strict_types=1);

namespace App\Domain\Saving\Models;

use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Saving\Enums\SavingAkadType;
use Database\Factories\SavingProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property SavingAkadType $akad_type
 * @property string|null $nisbah_member
 * @property string|null $nisbah_coop
 * @property int $deposit_coa_id
 * @property int $liability_coa_id
 */
class SavingProduct extends Model
{
    /** @use HasFactory<SavingProductFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'code', 'name', 'akad_type', 'nisbah_member', 'nisbah_coop',
        'deposit_coa_id', 'liability_coa_id', 'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'akad_type' => SavingAkadType::class,
            'nisbah_member' => 'decimal:2',
            'nisbah_coop' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): SavingProductFactory
    {
        return SavingProductFactory::new();
    }

    /** @return BelongsTo<CoaAccount, $this> */
    public function depositCoa(): BelongsTo
    {
        return $this->belongsTo(CoaAccount::class, 'deposit_coa_id');
    }

    /** @return BelongsTo<CoaAccount, $this> */
    public function liabilityCoa(): BelongsTo
    {
        return $this->belongsTo(CoaAccount::class, 'liability_coa_id');
    }

    /** @return HasMany<SavingAccount, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(SavingAccount::class);
    }
}
