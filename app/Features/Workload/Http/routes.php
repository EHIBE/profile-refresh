<?php

declare(strict_types=1);

use App\Features\Profiles\DTOs\RegisterProfileData;
use App\Features\Workload\Http\Controllers\ShowFakeProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/fake-upstream/profiles/{username}', ShowFakeProfileController::class)
    ->where('username', RegisterProfileData::USERNAME_PATTERN)
    ->withoutMiddleware('web')
    ->name('workload.fake-profile.show');
