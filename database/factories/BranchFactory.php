<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Security\Enums\BranchType;
use App\Domain\Security\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    protected $model = Branch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numericCode = $this->faker->unique()->numerify('###');

        return [
            'code' => 'BR-'.$numericCode,
            'branch_numeric_code' => $numericCode,
            'parent_id' => null,
            'name' => 'Kantor Cabang '.$this->faker->city(),
            'branch_type' => BranchType::BRANCH,
            'is_active' => true,
        ];
    }

    public function headOffice(): static
    {
        return $this->state(fn (array $attributes): array => [
            'code' => '000',
            'branch_numeric_code' => '000',
            'name' => 'Kantor Pusat',
            'branch_type' => BranchType::HEAD_OFFICE,
            'parent_id' => null,
        ]);
    }

    public function subBranch(?Branch $parent = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch_type' => BranchType::SUB_BRANCH,
            'parent_id' => $parent?->getKey(),
        ]);
    }
}
