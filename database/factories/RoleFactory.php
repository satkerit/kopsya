<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Security\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Str::upper($this->faker->unique()->lexify('ROLE_????')),
            'name' => $this->faker->jobTitle(),
            'max_approval_limit' => '0.00',
            'is_system_locked' => false,
        ];
    }

    public function withApprovalLimit(string $limit): static
    {
        return $this->state(fn (array $attributes): array => [
            'max_approval_limit' => $limit,
        ]);
    }
}
