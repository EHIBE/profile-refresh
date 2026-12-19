<?php

declare(strict_types=1);

use App\Features\Accounts\Providers\AccountsFeatureProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AccountsFeatureProvider::class,
];
