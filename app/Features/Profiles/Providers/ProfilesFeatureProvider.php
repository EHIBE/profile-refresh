<?php

declare(strict_types=1);

namespace App\Features\Profiles\Providers;

use App\Features\Profiles\Actions\LegacyRefreshProfileAction;
use App\Features\Profiles\Actions\RefreshProfileAction;
use App\Features\Profiles\Console\CooldownAccountCommand;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Policies\ProfilesPolicy;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class ProfilesFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->when([RefreshProfileAction::class, LegacyRefreshProfileAction::class])
            ->needs('$body_max_bytes')
            ->give(fn (Application $app): int => $app->make(Repository::class)->integer('refresh.body_max_bytes'));
    }

    public function boot(Gate $gate): void
    {
        $this->commands([CooldownAccountCommand::class]);

        $gate->define(ProfilesAccess::REFRESH, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(ProfilesPolicy::class)->refresh($user, $actor));
        $gate->define(ProfilesAccess::MANAGE, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(ProfilesPolicy::class)->manage($user, $actor));
    }
}
