<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('redirects guests from the root to the login screen', function (): void {
    $this->get('/')->assertRedirect(route('login'));
});

it('runs against the postgresql connection the ledger depends on', function (): void {
    expect(DB::connection()->getDriverName())->toBe('pgsql');
});
