<?php

declare(strict_types=1);

namespace App\Features\Upstream\Enums;

enum FailureCodeEnum: string
{
    case Timeout = 'timeout';
    case ConnectionFailed = 'connection_failed';
    case RedirectRefused = 'redirect_refused';
    case RateLimited = 'rate_limited';
    case ServerError = 'server_error';
    case Unauthorized = 'unauthorized';
    case Forbidden = 'forbidden';
    case NotFound = 'not_found';
    case Gone = 'gone';
    case ClientError = 'client_error';
    case RetryExhausted = 'retry_exhausted';
}
