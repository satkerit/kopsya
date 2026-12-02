<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Security\Enums\BranchType;
use App\Domain\Security\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    /**
     * Seed the head office first so `general.head_office_branch_id = 1` resolves,
     * then one operating branch. Idempotent on the unique branch code.
     */
    public function run(): void
    {
        Branch::query()->updateOrCreate(
            ['code' => '000'],
            ['branch_numeric_code' => '000', 'name' => 'Kantor Pusat', 'branch_type' => BranchType::HEAD_OFFICE, 'parent_id' => null, 'is_active' => true],
        );

        Branch::query()->updateOrCreate(
            ['code' => '001'],
            ['branch_numeric_code' => '001', 'name' => 'Kantor Cabang Utama', 'branch_type' => BranchType::BRANCH, 'parent_id' => null, 'is_active' => true],
        );
    }
}
