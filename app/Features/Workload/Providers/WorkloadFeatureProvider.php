<?php

declare(strict_types=1);

namespace App\Features\Workload\Providers;

use App\Features\Workload\Actions\RenderFakeProfileAction;
use App\Features\Workload\Policies\WorkloadAccess;
use App\Features\Workload\Policies\WorkloadPolicy;
use App\Shared\Authorization\ActorData;
use App\Shared\Http\WebRouteGroup;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class WorkloadFeatureProvider extends ServiceProvider
{
    private const array FAKE_ENVIRONMENTS = ['local', 'testing'];

    public function register(): void
    {
        $this->app->when(RenderFakeProfileAction::class)
            ->needs('$injects_latency')
            ->give(fn (Application $app): bool => $app->make(Repository::class)->get('app.env') === 'local');
    }

    public function boot(Gate $gate, Repository $config): void
    {
        $gate->define(WorkloadAccess::FAKE, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(WorkloadPolicy::class)->fake($user, $actor));

        if (in_array($config->get('app.env'), self::FAKE_ENVIRONMENTS, true) && $config->get('upstream.driver') === 'fake') {
            WebRouteGroup::register(__DIR__.'/../Http/routes.php');
        }
    }
}
