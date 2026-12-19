<?php

declare(strict_types=1);

use App\Shared\Authorization\RequiresAbility;

it('exposes the ability declared on a class', function (): void {
    $subject = new #[RequiresAbility('home.view')] class {};

    $attributes = new ReflectionClass($subject)->getAttributes(RequiresAbility::class);

    expect($attributes)->toHaveCount(1)
        ->and($attributes[0]->newInstance()->ability)->toBe('home.view');
});
