<?php

declare(strict_types=1);

namespace App\Features\Profiles\Enums;

enum ProfileStatusEnum: string
{
    case Fresh = 'fresh';
    case Stale = 'stale';
    case Failing = 'failing';
}
