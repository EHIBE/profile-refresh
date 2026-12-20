<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\DTOs\CooldownAccountData;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\AccountCacheKeys;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Contracts\Cache\Repository;

#[RequiresAbility(ProfilesAccess::MANAGE)]
final readonly class CooldownAccountAction
{
    /**
     * @param  Repository  $cache  the default store, shared by every worker
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private Repository $cache,
        private Clock $clock,
    ) {}

    /**
     * Stop every refresh of one account from calling the upstream until the cooldown ends.
     *
     * @throws ForbiddenException
     */
    public function execute(ActorData $actor, CooldownAccountData $input): void
    {
        $this->authorizer->authorize($actor, ProfilesAccess::MANAGE);

        $this->cache->put(AccountCacheKeys::cooldown($input->account_id), $this->clock->now()->getTimestamp() + $input->seconds, $input->seconds);
    }
}
