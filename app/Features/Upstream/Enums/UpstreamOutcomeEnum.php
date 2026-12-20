<?php

declare(strict_types=1);

namespace App\Features\Upstream\Enums;

enum UpstreamOutcomeEnum: string
{
    case Success = 'success';
    case RateLimited = 'rate_limited';
    case ServerError = 'server_error';
    case Timeout = 'timeout';
    case Malformed = 'malformed';
    case Permanent = 'permanent';
}
