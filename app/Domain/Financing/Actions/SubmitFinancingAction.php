<?php

declare(strict_types=1);

namespace App\Domain\Financing\Actions;

use App\Domain\Financing\Enums\FinancingAkadType;
use App\Domain\Financing\Enums\FinancingStatus;
use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\ShariaRuleEngine;
use Illuminate\Support\Facades\DB;

final class SubmitFinancingAction
{
    public function __construct(private readonly ShariaRuleEngine $engine) {}

    /** @param array<string, mixed> $data */
    public function handle(array $data): FinancingAccount
    {
        $this->engine->validate(FinancingAkadType::from((string) $data['akad_type']), $data);

        return DB::transaction(function () use ($data): FinancingAccount {
            $account = FinancingAccount::query()->create([
                'branch_id' => $data['branch_id'],
                'member_id' => $data['member_id'],
                'financing_product_id' => $data['financing_product_id'],
                'account_number' => $data['account_number'],
                'akad_type' => $data['akad_type'],
                'status' => FinancingStatus::SUBMITTED->value,
                'principal_amount' => $data['principal_amount'],
                'margin_amount' => $data['margin_amount'] ?? '0.00',
                'selling_price' => '0.00',
                'outstanding_principal' => $data['principal_amount'],
                'outstanding_margin' => $data['margin_amount'] ?? '0.00',
                'tenor_months' => $data['tenor_months'],
                'created_by' => $data['created_by'],
            ]);

            return $account;
        });
    }
}
