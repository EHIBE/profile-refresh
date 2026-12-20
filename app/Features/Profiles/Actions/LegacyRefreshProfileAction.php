<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\DTOs\RefreshProfileData;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\LegacyLikesHandler;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(ProfilesAccess::REFRESH)]
final readonly class LegacyRefreshProfileAction
{
    private const int LEGACY_ATTEMPTS = 3;

    /**
     * @param  UpstreamProfileClient  $upstream  retried three times with no isolation, as the incident code did
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private UpstreamProfileClient $upstream,
        private LegacyLikesHandler $handler,
        private ConnectionInterface $database,
    ) {}

    /**
     * Refresh a profile the way the incident code did, for the before run only.
     *
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function execute(ActorData $actor, RefreshProfileData $input): void
    {
        $this->authorizer->authorize($actor, ProfilesAccess::REFRESH);

        $profile = Profile::query()->find($input->profile_id) ?? throw NotFoundException::for('profile');
        $response = $this->upstream->fetch($profile->username, self::LEGACY_ATTEMPTS);

        $this->database->transaction(fn () => $this->handler->handle($profile, $response));
    }
}
