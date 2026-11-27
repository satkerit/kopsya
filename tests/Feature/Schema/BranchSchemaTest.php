<?php

declare(strict_types=1);

use App\Domain\Closing\Enums\AccountingPeriodStatus;
use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Security\Enums\BranchType;
use App\Domain\Security\Models\Branch;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('casts the branch type to the BranchType enum', function (): void {
    $branch = Branch::factory()->create([
        'code' => '000',
        'name' => 'Kantor Pusat',
        'branch_type' => BranchType::HEAD_OFFICE,
    ]);

    expect($branch->refresh()->branch_type)->toBe(BranchType::HEAD_OFFICE)
        ->and($branch->parent_id)->toBeNull();
});

it('links a sub-branch to its parent branch', function (): void {
    $parent = Branch::factory()->create(['code' => '001']);
    $child = Branch::factory()->create(['code' => '001-01', 'parent_id' => $parent->getKey()]);

    $child->load('parent');

    expect($child->parent->is($parent))->toBeTrue()
        ->and($parent->children()->pluck('code')->all())->toBe(['001-01']);
});

it('rejects an unknown branch type at the database level', function (): void {
    expect(fn () => DB::table('branches')->insert([
        'code' => '999',
        'name' => 'Cabang Tidak Sah',
        'branch_type' => 'KIOSK',
        'is_active' => true,
    ]))->toThrow(QueryException::class);
});

it('rejects a duplicate branch code', function (): void {
    Branch::factory()->create(['code' => '001']);

    expect(fn () => DB::table('branches')->insert([
        'code' => '001',
        'name' => 'Cabang Duplikat',
        'branch_type' => 'BRANCH',
        'is_active' => true,
    ]))->toThrow(QueryException::class);
});

it('defaults an accounting period to OPEN', function (): void {
    $branch = Branch::factory()->create();

    $period = AccountingPeriod::create([
        'branch_id' => $branch->getKey(),
        'business_date' => '2026-01-02',
    ]);

    expect($period->refresh()->status)->toBe(AccountingPeriodStatus::OPEN)
        ->and($period->business_date->toDateString())->toBe('2026-01-02');
});

it('rejects a duplicate period for the same branch and business date', function (): void {
    $branch = Branch::factory()->create();

    AccountingPeriod::create([
        'branch_id' => $branch->getKey(),
        'business_date' => '2026-01-02',
    ]);

    expect(fn () => DB::table('accounting_periods')->insert([
        'branch_id' => $branch->getKey(),
        'business_date' => '2026-01-02',
        'status' => 'OPEN',
    ]))->toThrow(QueryException::class);
});

it('rejects an unknown accounting period status', function (): void {
    $branch = Branch::factory()->create();

    expect(fn () => DB::table('accounting_periods')->insert([
        'branch_id' => $branch->getKey(),
        'business_date' => '2026-01-03',
        'status' => 'LOCKED',
    ]))->toThrow(QueryException::class);
});
