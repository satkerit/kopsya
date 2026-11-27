<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Parameter\Models\ParameterGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ParameterGroup>
 */
class ParameterGroupFactory extends Factory
{
    protected $model = ParameterGroup::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Str::upper($this->faker->unique()->lexify('GROUP_????')),
            'name' => $this->faker->words(2, true),
            'sort_order' => $this->faker->numberBetween(0, 20),
        ];
    }
}
