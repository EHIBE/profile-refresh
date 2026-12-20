<?php

declare(strict_types=1);

use App\Features\Profiles\DTOs\RegisterProfileData;
use App\Features\Workload\Http\Controllers\ShowFakeProfileController;
use App\Features\Workload\Http\Controllers\ShowWorkloadController;
use App\Features\Workload\Http\Controllers\StartWorkloadController;
use App\Shared\Http\RateLimiters;
use Illuminate\Support\Facades\Route;

Route::get('/workload', ShowWorkloadController::class)->middleware('throttle:'.RateLimiters::PAGES)->name('workload.run.show');
Route::post('/workload/runs', StartWorkloadController::class)->middleware('throttle:'.RateLimiters::WORKLOAD)->name('workload.run.store');

if (in_array(config('app.env'), ['local', 'testing'], true) && config('upstream.driver') === 'fake') {
    Route::get('/fake-upstream/profiles/{username}', ShowFakeProfileController::class)
        ->where('username', RegisterProfileData::USERNAME_PATTERN)
        ->withoutMiddleware('web')
        ->name('workload.fake-profile.show');
}
