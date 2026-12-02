<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Member\Models\Member;
use App\Domain\Saving\Enums\SavingAccountStatus;
use App\Domain\Saving\Models\SavingAccount;
use App\Domain\Saving\Models\SavingProduct;
use App\Domain\Security\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavingAccount>
 */
class SavingAccountFactory extends Factory
{
    protected $model = SavingAccount::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'member_id' => Member::factory(),
            'saving_product_id' => SavingProduct::factory(),
            'account_number' => $this->faker->unique()->numerify('##########'),
            'balance' => '0.00',
            'status' => SavingAccountStatus::ACTIVE,
            'opened_at' => now(),
        ];
    }
}
