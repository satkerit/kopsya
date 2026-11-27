<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Security\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    protected $model = Permission::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'module' => 'SAVING',
            'code' => 'saving.'.$this->faker->unique()->word().'.view',
            'name' => $this->faker->sentence(3),
            'is_critical' => false,
        ];
    }

    public function critical(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_critical' => true,
        ]);
    }
}
