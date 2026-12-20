<?php

declare(strict_types=1);

namespace App\Features\Profiles\Providers;

use App\Features\Profiles\Actions\ClaimDueProfilesAction;
use App\Features\Profiles\Actions\LegacyRefreshProfileAction;
use App\Features\Profiles\Actions\RefreshProfileAction;
use App\Features\Profiles\Console\CooldownAccountCommand;
use App\Features\Profiles\Console\DispatchDueProfilesCommand;
use App\Features\Profiles\Contracts\RefreshMetricsQuery;
use App\Features\Profiles\Events\ProfileRefreshFailed;
use App\Features\Profiles\Listeners\RaiseRefreshAlertListener;
use App\Features\Profiles\Models\Queries\EloquentRefreshMetricsQuery;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Policies\ProfilesPolicy;
use App\Shared\Authorization\ActorData;
use App\Shared\Http\WebRouteGroup;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class ProfilesFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RefreshMetricsQuery::class, EloquentRefreshMetricsQuery::class);

        $this->app->when([RefreshProfileAction::class, LegacyRefreshProfileAction::class])
            ->needs('$body_max_bytes')
            ->give(fn (Application $app): int => $app->make(Repository::class)->integer('refresh.body_max_bytes'));

        $this->app->when(ClaimDueProfilesAction::class)
            ->needs('$account_allowlist')
            ->give(fn (Application $app): ?array => self::allowlist($app->make(Repository::class)->get('refresh.account_allowlist')));

        $this->app->when(ClaimDueProfilesAction::class)
            ->needs('$heavy_queue_enabled')
            ->give(fn (Application $app): bool => $app->make(Repository::class)->boolean('refresh.heavy_queue_enabled'));
    }

    public function boot(Gate $gate, Dispatcher $events): void
    {
        $events->listen(ProfileRefreshFailed::class, RaiseRefreshAlertListener::class);

        $this->commands([CooldownAccountCommand::class, DispatchDueProfilesCommand::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(DispatchDueProfilesCommand::class)->everyMinute()->withoutOverlapping()->onOneServer();
        });

        WebRouteGroup::register(__DIR__.'/../Http/routes.php');

        $gate->define(ProfilesAccess::VIEW, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(ProfilesPolicy::class)->view($user, $actor));
        $gate->define(ProfilesAccess::REFRESH, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(ProfilesPolicy::class)->refresh($user, $actor));
        $gate->define(ProfilesAccess::MANAGE, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(ProfilesPolicy::class)->manage($user, $actor));
    }

    /**
     * @return list<int>|null
     */
    private static function allowlist(mixed $configured): ?array
    {
        if (! is_array($configured) || $configured === []) {
            return null;
        }

        return array_values(array_filter(array_map(fn (mixed $id): int|false => filter_var($id, FILTER_VALIDATE_INT), $configured), is_int(...)));
    }
}
