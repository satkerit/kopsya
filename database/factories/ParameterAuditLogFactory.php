<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Parameter\Models\ParameterAuditLog;
use App\Domain\Parameter\Models\SystemParameter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParameterAuditLog>
 */
class ParameterAuditLogFactory extends Factory
{
    protected $model = ParameterAuditLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parameter_id' => SystemParameter::factory(),
            'branch_id' => null,
            'old_value' => '0',
            'new_value' => '1',
            'reason' => $this->faker->sentence(),
            'changed_by' => User::factory(),
            'approved_by' => User::factory(),
            'ip_address' => $this->faker->ipv4(),
        ];
    }
}
