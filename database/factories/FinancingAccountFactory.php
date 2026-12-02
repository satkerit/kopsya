<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Financing\Enums\FinancingAkadType;
use App\Domain\Financing\Enums\FinancingStatus;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\Models\FinancingProduct;
use App\Domain\Member\Models\Member;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FinancingAccount> */
class FinancingAccountFactory extends Factory
{
    protected $model = FinancingAccount::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'member_id' => Member::factory(),
            'financing_product_id' => FinancingProduct::factory(),
            'account_number' => $this->faker->unique()->numerify('FIN########'),
            'akad_type' => FinancingAkadType::MURABAHAH,
            'status' => FinancingStatus::SUBMITTED,
            'principal_amount' => '10000000.00',
            'margin_amount' => '2000000.00',
            'selling_price' => '12000000.00',
            'outstanding_principal' => '10000000.00',
            'outstanding_margin' => '2000000.00',
            'tenor_months' => 12,
            'created_by' => User::factory(),
            'approved_by' => null,
        ];
    }
}
