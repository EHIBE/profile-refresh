<?php

declare(strict_types=1);

use App\Features\Accounts\Providers\AccountsFeatureProvider;
use App\Features\Home\Providers\HomeFeatureProvider;
use App\Features\Profiles\Providers\ProfilesFeatureProvider;
use App\Features\Upstream\Providers\UpstreamFeatureProvider;
use App\Features\Workload\Providers\WorkloadFeatureProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    AccountsFeatureProvider::class,
    HomeFeatureProvider::class,
    UpstreamFeatureProvider::class,
    ProfilesFeatureProvider::class,
    WorkloadFeatureProvider::class,
];
