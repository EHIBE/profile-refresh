<?php

declare(strict_types=1);

use App\Shared\Core\Problems\ProblemType;

it('maps each problem type to its status and title', function (ProblemType $type, int $status, string $title): void {
    expect($type->status())->toBe($status)
        ->and($type->title())->toBe($title);
})->with([
    'unauthenticated' => [ProblemType::Unauthenticated, 401, 'Unauthenticated'],
    'forbidden' => [ProblemType::Forbidden, 403, 'Forbidden'],
    'not found' => [ProblemType::NotFound, 404, 'Not found'],
    'request rejected' => [ProblemType::RequestRejected, 400, 'Request rejected'],
    'validation failed' => [ProblemType::ValidationFailed, 422, 'Validation failed'],
    'payload too large' => [ProblemType::PayloadTooLarge, 413, 'Payload too large'],
    'rate limited' => [ProblemType::RateLimited, 429, 'Rate limited'],
    'server error' => [ProblemType::ServerError, 500, 'Server error'],
]);
