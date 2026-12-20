<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\DTOs\ProfileListInput;
use App\Features\Profiles\DTOs\ProfileListPageData;
use App\Features\Profiles\Models\Queries\ProfileListQuery;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\ForbiddenException;

#[RequiresAbility(ProfilesAccess::VIEW)]
final readonly class ListProfilesAction
{
    /**
     * @param  ProfileListQuery  $profiles  Scout search over username and display name
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private ProfileListQuery $profiles,
    ) {}

    /**
     * Return one page of profiles matching the search, with a status computed from the clock.
     *
     * @throws ForbiddenException
     */
    public function execute(ActorData $actor, ProfileListInput $input): ProfileListPageData
    {
        $this->authorizer->authorize($actor, ProfilesAccess::VIEW);

        return $this->profiles->page($input);
    }
}
