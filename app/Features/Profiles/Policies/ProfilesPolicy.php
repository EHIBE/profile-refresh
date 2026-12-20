<?php

declare(strict_types=1);

namespace App\Features\Profiles\Policies;

use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKindEnum;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;

final readonly class ProfilesPolicy
{
    private const array VIEW_ENVIRONMENTS = ['local', 'testing'];

    private const array VIEW_ACTOR_KINDS = [ActorKindEnum::Guest, ActorKindEnum::System];

    public function __construct(private Repository $config) {}

    public function view(?Authenticatable $user, ActorData $actor): bool
    {
        return in_array($this->config->get('app.env'), self::VIEW_ENVIRONMENTS, true)
            && in_array($actor->kind, self::VIEW_ACTOR_KINDS, true);
    }

    public function refresh(?Authenticatable $user, ActorData $actor): bool
    {
        return $actor->isSystem();
    }

    public function manage(?Authenticatable $user, ActorData $actor): bool
    {
        return $actor->isSystem();
    }
}
