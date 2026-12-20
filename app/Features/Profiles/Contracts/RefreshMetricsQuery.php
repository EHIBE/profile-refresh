<?php

declare(strict_types=1);

namespace App\Features\Profiles\Contracts;

use App\Features\Profiles\DTOs\PendingStateData;
use App\Features\Profiles\DTOs\RefreshMetricsData;

interface RefreshMetricsQuery
{
    /**
     * @param  list<int>  $account_ids
     */
    public function forAccounts(array $account_ids): RefreshMetricsData;

    /**
     * @param  list<int>  $account_ids
     */
    public function pending(array $account_ids): PendingStateData;
}
