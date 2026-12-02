<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Financing\Enums\FinancingAkadType;
use App\Domain\Financing\Models\FinancingProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FinancingProduct> */
class FinancingProductFactory extends Factory
{
    protected $model = FinancingProduct::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => strtoupper($this->faker->unique()->bothify('FIN-###')),
            'name' => 'Murabahah',
            'akad_type' => FinancingAkadType::MURABAHAH,
            'is_active' => true,
        ];
    }
}
