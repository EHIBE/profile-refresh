<?php

declare(strict_types=1);

namespace App\Features\Profiles\Providers;

use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Policies\ProfilesPolicy;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\ServiceProvider;

final class ProfilesFeatureProvider extends ServiceProvider
{
    public function boot(Gate $gate): void
    {
        $gate->define(ProfilesAccess::REFRESH, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(ProfilesPolicy::class)->refresh($user, $actor));
    }
}
