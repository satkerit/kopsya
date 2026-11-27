<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Master data in dependency order: branches anchor COA balances and RBAC
     * scoping, COA rows are referenced by accounting parameters, parameters load
     * before RBAC so role permission sync sees the full catalogue.
     */
    public function run(): void
    {
        $this->call([
            BranchSeeder::class,
            CoaSeeder::class,
            ParameterSeeder::class,
            RbacSeeder::class,
        ]);
    }
}
