<?php

declare(strict_types=1);

use App\Shared\Core\Problems\NotFoundException;
use App\Shared\Core\Problems\ProblemType;

it('describes a missing record as a 404 problem', function (): void {
    $exception = NotFoundException::for('profile');

    expect($exception->problemType())->toBe(ProblemType::NotFound)
        ->and($exception->getStatusCode())->toBe(404)
        ->and($exception->getMessage())->toBe('The requested profile was not found.')
        ->and($exception->problemExtensions())->toBe(['record' => 'profile']);
});
