<?php

declare(strict_types=1);

namespace App\Features\Home\Providers;

use App\Shared\Http\WebRouteGroup;
use Illuminate\Support\ServiceProvider;

final class HomeFeatureProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Views', 'home');

        WebRouteGroup::register(__DIR__.'/../Http/routes.php');
    }
}
