<?php

declare(strict_types=1);

namespace App\Providers;

use App\Shared\Core\Clock;
use App\Shared\Core\SystemClock;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Clock::class, SystemClock::class);
    }

    public function boot(): void {}
}
