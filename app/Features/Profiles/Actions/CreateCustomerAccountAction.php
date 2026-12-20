<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\DTOs\CreateCustomerAccountData;
use App\Features\Profiles\DTOs\CustomerAccountData;
use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(ProfilesAccess::MANAGE)]
final readonly class CreateCustomerAccountAction
{
    /**
     * @param  ConnectionInterface  $database  wraps the insert so a failure leaves no row
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private ConnectionInterface $database,
    ) {}

    /**
     * Create a customer account by name once, returning the existing account on a repeat.
     *
     * @throws ForbiddenException
     */
    public function execute(ActorData $actor, CreateCustomerAccountData $input): CustomerAccountData
    {
        $this->authorizer->authorize($actor, ProfilesAccess::MANAGE);

        return CustomerAccountData::fromModel($this->database->transaction(
            fn (): CustomerAccount => CustomerAccount::query()->firstOrCreate(['name' => $input->name], ['is_heavy' => $input->is_heavy]),
        ));
    }
}
