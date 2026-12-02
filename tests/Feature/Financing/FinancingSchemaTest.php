<?php

declare(strict_types=1);

use App\Domain\Financing\Models\FinancingProduct;
use App\Domain\Member\Models\Member;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('rejects invalid akad_type and status at database level', function (): void {
    $base = [
        'branch_id' => Branch::factory()->create()->id,
        'member_id' => Member::factory()->create()->id,
        'financing_product_id' => FinancingProduct::factory()->create()->id,
        'account_number' => 'FIN000001',
        'akad_type' => 'MURABAHAH',
        'status' => 'SUBMITTED',
        'principal_amount' => '1000000.00',
        'margin_amount' => '0.00',
        'selling_price' => '1000000.00',
        'outstanding_principal' => '1000000.00',
        'outstanding_margin' => '0.00',
        'tenor_months' => 12,
        'created_by' => User::factory()->create()->id,
        'created_at' => now(),
        'updated_at' => now(),
    ];

    expect(fn () => DB::table('financing_accounts')->insert(array_merge($base, ['account_number' => 'FIN000002', 'akad_type' => 'INVALID'])))
        ->toThrow(QueryException::class);

    expect(fn () => DB::table('financing_accounts')->insert(array_merge($base, ['account_number' => 'FIN000003', 'status' => 'INVALID'])))
        ->toThrow(QueryException::class);
});
