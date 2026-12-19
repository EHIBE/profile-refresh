<?php

declare(strict_types=1);

namespace App\Shared\Http;

use Illuminate\Support\Facades\Route;

final class WebRouteGroup
{
    public static function register(string $routes_file): void
    {
        Route::middleware('web')->group($routes_file);
    }
}
