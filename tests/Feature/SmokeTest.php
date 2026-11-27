<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('serves the application', function () {
    $this->get('/')->assertOk();
});

it('runs against the postgresql connection the ledger depends on', function () {
    expect(DB::connection()->getDriverName())->toBe('pgsql');
});
