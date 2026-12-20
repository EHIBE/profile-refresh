<?php

declare(strict_types=1);

use App\Features\Profiles\Actions\CreateCustomerAccountAction;
use App\Features\Profiles\DTOs\CreateCustomerAccountData;
use App\Features\Profiles\Models\CustomerAccount;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ForbiddenException;
use Tests\Support\Thrown;

it('creates an account once by name', function (): void {
    $action = app(CreateCustomerAccountAction::class);

    $first = $action->execute(ActorData::system(), new CreateCustomerAccountData('Busy run 7', true));
    $second = $action->execute(ActorData::system(), new CreateCustomerAccountData('Busy run 7', true));

    expect($second->id)->toBe($first->id)
        ->and($first->is_heavy)->toBeTrue()
        ->and(CustomerAccount::query()->count())->toBe(1);
});

it('refuses user and guest actors', function (ActorData $actor): void {
    Thrown::by(fn (): mixed => app(CreateCustomerAccountAction::class)->execute($actor, new CreateCustomerAccountData('Busy run 7', true)), ForbiddenException::class);

    expect(CustomerAccount::query()->count())->toBe(0);
})->with([
    'user' => [ActorData::user(1)],
    'guest' => [ActorData::guest()],
]);
