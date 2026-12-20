<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\DTOs\ProfileDetailPageData;
use App\Features\Profiles\DTOs\ShowProfileData;
use App\Features\Profiles\Models\Queries\ProfileDetailQuery;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;

#[RequiresAbility(ProfilesAccess::VIEW)]
final readonly class ShowProfileAction
{
    /**
     * @param  ProfileDetailQuery  $profiles  one profile and its last 50 attempts
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private ProfileDetailQuery $profiles,
    ) {}

    /**
     * Return one profile with its newest attempts first.
     *
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function execute(ActorData $actor, ShowProfileData $input): ProfileDetailPageData
    {
        $this->authorizer->authorize($actor, ProfilesAccess::VIEW);

        return $this->profiles->find($input->profile_id) ?? throw NotFoundException::for('profile');
    }
}
