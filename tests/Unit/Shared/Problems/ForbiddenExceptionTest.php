<?php

declare(strict_types=1);

use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\ProblemType;

it('describes a denied action as a 403 problem without extra detail', function (): void {
    $exception = ForbiddenException::denied();

    expect($exception->problemType())->toBe(ProblemType::Forbidden)
        ->and($exception->getStatusCode())->toBe(403)
        ->and($exception->getMessage())->toBe('This action is not allowed.')
        ->and($exception->problemExtensions())->toBeEmpty()
        ->and($exception->getHeaders())->toBeEmpty();
});
