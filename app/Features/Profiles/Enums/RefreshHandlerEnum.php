<?php

declare(strict_types=1);

namespace App\Features\Profiles\Enums;

enum RefreshHandlerEnum: string
{
    case Legacy = 'legacy';
    case Fixed = 'fixed';
}
