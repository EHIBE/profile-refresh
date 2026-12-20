<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    #[\Override]
    protected $rootView = 'app';
}
