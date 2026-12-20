<?php

declare(strict_types=1);

namespace App\Features\Profiles\Policies;

use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Authenticatable;

final readonly class ProfilesPolicy
{
    public function refresh(?Authenticatable $user, ActorData $actor): bool
    {
        return $actor->isSystem();
    }

    public function manage(?Authenticatable $user, ActorData $actor): bool
    {
        return $actor->isSystem();
    }
}
