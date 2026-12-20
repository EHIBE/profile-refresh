<?php

declare(strict_types=1);

namespace App\Features\Upstream\Policies;

use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Authenticatable;

final readonly class UpstreamPolicy
{
    public function probe(?Authenticatable $user, ActorData $actor): bool
    {
        return $actor->isSystem();
    }
}
