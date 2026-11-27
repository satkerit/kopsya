<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Accounting\Enums\CoaCategory;
use App\Domain\Accounting\Enums\NormalBalance;
use App\Domain\Accounting\Models\CoaAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoaAccount>
 */
class CoaAccountFactory extends Factory
{
    protected $model = CoaAccount::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => $this->faker->unique()->numerify('#-##-##-##'),
            'name' => $this->faker->words(3, true),
            'category' => CoaCategory::ASSET,
            'normal_balance' => NormalBalance::DEBIT,
            'is_header' => false,
            'is_rak' => false,
        ];
    }

    public function headerAccount(CoaCategory $category = CoaCategory::ASSET, NormalBalance $balance = NormalBalance::DEBIT): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => $category,
            'normal_balance' => $balance,
            'is_header' => true,
        ]);
    }

    public function rak(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_rak' => true,
        ]);
    }
}
