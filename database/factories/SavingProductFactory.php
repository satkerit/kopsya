<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Accounting\Models\CoaAccount;
use App\Domain\Saving\Enums\SavingAkadType;
use App\Domain\Saving\Models\SavingProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavingProduct>
 */
class SavingProductFactory extends Factory
{
    protected $model = SavingProduct::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => strtoupper($this->faker->unique()->bothify('SAV-###')),
            'name' => 'Tabungan Wadiah',
            'akad_type' => SavingAkadType::WADIAH,
            'nisbah_member' => null,
            'nisbah_coop' => null,
            'deposit_coa_id' => CoaAccount::factory(),
            'liability_coa_id' => CoaAccount::factory(),
            'is_active' => true,
        ];
    }

    public function mudharabah(): static
    {
        return $this->state(fn (array $a): array => [
            'akad_type' => SavingAkadType::MUDHARABAH_MUTLAQAH,
            'nisbah_member' => '60.00',
            'nisbah_coop' => '40.00',
        ]);
    }
}
