<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Registers the domain layer of the modular monolith.
 *
 * Every contract/implementation pair under `app/Domain` is bound here so the
 * rest of the application receives its dependencies through the container
 * (constructor injection) instead of calling app()/resolve().
 */
final class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Domain bindings land here as each service is implemented.
    }
}
