<?php

declare(strict_types=1);

namespace App\Shared\Http;

use Illuminate\Support\Facades\Route;

final class ApiRouteGroup
{
    public const string PREFIX = 'api/v1';

    public static function register(string $routes_file): void
    {
        if (app()->routesAreCached()) {
            return;
        }

        Route::prefix(self::PREFIX)
            ->middleware(['api', 'throttle:'.RateLimiters::API])
            ->group($routes_file);
    }
}
