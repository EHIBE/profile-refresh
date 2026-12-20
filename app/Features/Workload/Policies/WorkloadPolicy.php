<?php

declare(strict_types=1);

namespace App\Features\Workload\Policies;

use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKindEnum;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;

final readonly class WorkloadPolicy
{
    private const array ALLOWED_ENVIRONMENTS = ['local', 'testing'];

    private const array ALLOWED_ACTOR_KINDS = [ActorKindEnum::Guest, ActorKindEnum::System];

    public function __construct(private Repository $config) {}

    public function fake(?Authenticatable $user, ActorData $actor): bool
    {
        return $this->allows($actor);
    }

    public function run(?Authenticatable $user, ActorData $actor): bool
    {
        return $this->allows($actor);
    }

    public function view(?Authenticatable $user, ActorData $actor): bool
    {
        return $this->allows($actor);
    }

    private function allows(ActorData $actor): bool
    {
        return in_array($this->config->get('app.env'), self::ALLOWED_ENVIRONMENTS, true)
            && in_array($actor->kind, self::ALLOWED_ACTOR_KINDS, true);
    }
}
