<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserBranchRole>
 */
class UserBranchRoleFactory extends Factory
{
    protected $model = UserBranchRole::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'branch_id' => Branch::factory(),
            'role_id' => Role::factory(),
            'is_default' => false,
            'valid_from' => '2026-01-01',
            'valid_until' => null,
        ];
    }

    public function expired(string $validUntil = '2026-06-30'): static
    {
        return $this->state(fn (array $attributes): array => [
            'valid_until' => $validUntil,
        ]);
    }
}
