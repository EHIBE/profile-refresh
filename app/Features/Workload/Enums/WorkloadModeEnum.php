<?php

declare(strict_types=1);

namespace App\Features\Workload\Enums;

enum WorkloadModeEnum: string
{
    case Legacy = 'legacy';
    case Fixed = 'fixed';
}
