<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\DTOs\ProfileData;
use App\Features\Profiles\DTOs\RegisterProfileData;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Features\Upstream\Exceptions\InvalidUsernameException;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(ProfilesAccess::MANAGE)]
final readonly class RegisterProfileAction
{
    /**
     * @param  ConnectionInterface  $database  wraps the insert so a failure leaves no row
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private ConnectionInterface $database,
    ) {}

    /**
     * Register a lowercased username under an account once, returning the existing row on a repeat.
     *
     * @throws ForbiddenException
     * @throws InvalidUsernameException
     */
    public function execute(ActorData $actor, RegisterProfileData $input): ProfileData
    {
        $this->authorizer->authorize($actor, ProfilesAccess::MANAGE);

        $username = strtolower($input->username);

        if (preg_match('/\A'.RegisterProfileData::USERNAME_PATTERN.'\z/', $username) !== 1) {
            throw InvalidUsernameException::rejected();
        }

        return ProfileData::fromModel($this->database->transaction(
            fn (): Profile => Profile::query()->firstOrCreate(['account_id' => $input->account_id, 'username' => $username]),
        ));
    }
}
