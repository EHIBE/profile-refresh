<?php

declare(strict_types=1);

namespace App\Features\Workload\Enums;

enum PayloadFormatEnum: string
{
    case New = 'new';
    case Old = 'old';
}
