<?php

declare(strict_types=1);

namespace App\Features\Profiles\Support;

use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class ProfilesAuthorizer
{
    public function __construct(private Gate $gate) {}

    /**
     * @throws ForbiddenException
     */
    public function authorize(ActorData $actor, string $ability): void
    {
        if ($this->gate->forUser(null)->denies($ability, [$actor])) {
            throw ForbiddenException::denied();
        }
    }
}
