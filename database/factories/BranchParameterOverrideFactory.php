<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Parameter\Models\BranchParameterOverride;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BranchParameterOverride>
 */
class BranchParameterOverrideFactory extends Factory
{
    protected $model = BranchParameterOverride::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'parameter_id' => SystemParameter::factory()->branchOverridable(),
            'override_value' => '0',
            'approved_by' => User::factory(),
        ];
    }
}
