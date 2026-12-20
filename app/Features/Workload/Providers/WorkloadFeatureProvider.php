<?php

declare(strict_types=1);

namespace App\Features\Workload\Providers;

use App\Features\Profiles\Events\RefreshJobCompleted;
use App\Features\Workload\Actions\RenderFakeProfileAction;
use App\Features\Workload\Actions\ShowWorkloadAction;
use App\Features\Workload\Actions\StartWorkloadAction;
use App\Features\Workload\Console\RunWorkloadCommand;
use App\Features\Workload\Console\WorkloadReportCommand;
use App\Features\Workload\Policies\WorkloadAccess;
use App\Features\Workload\Policies\WorkloadPolicy;
use App\Features\Workload\Support\WorkloadCounters;
use App\Shared\Authorization\ActorData;
use App\Shared\Http\WebRouteGroup;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Support\ServiceProvider;

final class WorkloadFeatureProvider extends ServiceProvider
{
    private const array FAKE_ENVIRONMENTS = ['local', 'testing'];

    public function register(): void
    {
        $this->app->when(RenderFakeProfileAction::class)
            ->needs('$injects_latency')
            ->give(fn (Application $app): bool => $app->make(Repository::class)->get('app.env') === 'local');

        $this->app->when([StartWorkloadAction::class, ShowWorkloadAction::class])
            ->needs('$workload_enabled')
            ->give(fn (Application $app): bool => self::servesFake($app->make(Repository::class)));

        $this->app->when(WorkloadCounters::class)
            ->needs('$upstream_host')
            ->give(fn (Application $app): string => (string) parse_url($app->make(Repository::class)->string('upstream.base_url'), PHP_URL_HOST));
    }

    public function boot(Gate $gate, Dispatcher $events): void
    {
        $this->commands([RunWorkloadCommand::class, WorkloadReportCommand::class]);

        $gate->define(WorkloadAccess::FAKE, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(WorkloadPolicy::class)->fake($user, $actor));
        $gate->define(WorkloadAccess::RUN, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(WorkloadPolicy::class)->run($user, $actor));
        $gate->define(WorkloadAccess::VIEW, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(WorkloadPolicy::class)->view($user, $actor));

        $events->listen(RefreshJobCompleted::class, WorkloadCounters::class.'@countCompletedJob');
        $events->listen(RequestSending::class, WorkloadCounters::class.'@countUpstreamRequest');

        WebRouteGroup::register(__DIR__.'/../Http/routes.php');
    }

    private static function servesFake(Repository $config): bool
    {
        return in_array($config->get('app.env'), self::FAKE_ENVIRONMENTS, true) && $config->get('upstream.driver') === 'fake';
    }
}
