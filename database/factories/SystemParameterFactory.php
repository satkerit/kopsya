<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Models\ParameterGroup;
use App\Domain\Parameter\Models\SystemParameter;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SystemParameter>
 */
class SystemParameterFactory extends Factory
{
    protected $model = SystemParameter::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => ParameterGroup::factory(),
            'param_key' => $this->faker->unique()->slug(3),
            'label' => $this->faker->sentence(3),
            'description' => null,
            'data_type' => ParameterDataType::STRING,
            'default_value' => '0',
            'current_value' => '0',
            'validation_rule' => null,
            'is_branch_overridable' => false,
            'requires_maker_checker' => true,
            'updated_by' => null,
        ];
    }

    public function ofType(ParameterDataType $type): static
    {
        return $this->state(fn (array $attributes): array => [
            'data_type' => $type,
        ]);
    }

    public function branchOverridable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_branch_overridable' => true,
        ]);
    }

    public function keyed(string $paramKey): static
    {
        return $this->state(fn (array $attributes): array => [
            'param_key' => Str::lower($paramKey),
        ]);
    }
}
