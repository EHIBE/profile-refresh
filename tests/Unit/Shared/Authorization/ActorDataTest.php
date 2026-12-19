<?php

declare(strict_types=1);

use App\Shared\Authorization\ActorData;

it('describes a signed in user by id', function (): void {
    $actor = ActorData::user(42);

    expect($actor->id)->toBe(42)
        ->and($actor->isSystem())->toBeFalse();
});

it('describes the system actor for console and queued work', function (): void {
    $actor = ActorData::system();

    expect($actor->id)->toBeNull()
        ->and($actor->isSystem())->toBeTrue();
});
