<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

enum ProblemType: string
{
    case Unauthenticated = 'unauthenticated';
    case Forbidden = 'forbidden';
    case NotFound = 'not_found';
    case RequestRejected = 'request_rejected';
    case ValidationFailed = 'validation_failed';
    case PayloadTooLarge = 'payload_too_large';
    case RateLimited = 'rate_limited';
    case ServerError = 'server_error';

    public function status(): int
    {
        return match ($this) {
            self::Unauthenticated => 401,
            self::Forbidden => 403,
            self::NotFound => 404,
            self::RequestRejected => 400,
            self::ValidationFailed => 422,
            self::PayloadTooLarge => 413,
            self::RateLimited => 429,
            self::ServerError => 500,
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::Unauthenticated => 'Unauthenticated',
            self::Forbidden => 'Forbidden',
            self::NotFound => 'Not found',
            self::RequestRejected => 'Request rejected',
            self::ValidationFailed => 'Validation failed',
            self::PayloadTooLarge => 'Payload too large',
            self::RateLimited => 'Rate limited',
            self::ServerError => 'Server error',
        };
    }
}
