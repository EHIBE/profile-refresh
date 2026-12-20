<?php

declare(strict_types=1);

namespace App\Features\Profiles\Enums;

enum RefreshOutcomeEnum: string
{
    case Success = 'success';
    case Duplicate = 'duplicate';
    case Stale = 'stale';
    case RateLimited = 'rate_limited';
    case ServerError = 'server_error';
    case Timeout = 'timeout';
    case Malformed = 'malformed';
    case Permanent = 'permanent';
    case CooldownSkipped = 'cooldown_skipped';
    case Corrupted = 'corrupted';
}
