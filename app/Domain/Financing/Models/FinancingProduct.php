<?php

declare(strict_types=1);

namespace App\Domain\Financing\Models;

use App\Domain\Financing\Enums\FinancingAkadType;
use Database\Factories\FinancingProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancingProduct extends Model
{
    /** @use HasFactory<FinancingProductFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['code', 'name', 'akad_type', 'is_active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['akad_type' => FinancingAkadType::class, 'is_active' => 'boolean'];
    }

    protected static function newFactory(): FinancingProductFactory
    {
        return FinancingProductFactory::new();
    }

    /** @return HasMany<FinancingAccount, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(FinancingAccount::class);
    }
}
