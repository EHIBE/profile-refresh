<?php

declare(strict_types=1);

namespace App\Features\Upstream\Enums;

enum TransportFailureEnum: string
{
    case ConnectTimeout = 'connect_timeout';
    case ReadTimeout = 'read_timeout';
    case ConnectionFailed = 'connection_failed';
}
