<?php

declare(strict_types=1);

namespace App\Domain\Parameter\Models;

use Database\Factories\ParameterGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Groups related system parameters for the management UI (docs/04).
 * The table is a static catalogue and carries no timestamps.
 */
class ParameterGroup extends Model
{
    /** @use HasFactory<ParameterGroupFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['code', 'name', 'sort_order'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected static function newFactory(): ParameterGroupFactory
    {
        return ParameterGroupFactory::new();
    }

    /**
     * @return HasMany<SystemParameter, $this>
     */
    public function parameters(): HasMany
    {
        return $this->hasMany(SystemParameter::class, 'group_id');
    }
}
