<?php

declare(strict_types=1);

namespace App\Features\Workload\Policies;

final class WorkloadAccess
{
    public const string FAKE = 'workload.fake';

    public const string RUN = 'workload.run';

    public const string VIEW = 'workload.view';
}
