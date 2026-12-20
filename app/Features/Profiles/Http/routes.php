<?php

declare(strict_types=1);

use App\Features\Profiles\Http\Controllers\ListProfilesController;
use App\Features\Profiles\Http\Controllers\ShowProfileController;
use App\Shared\Http\RateLimiters;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:'.RateLimiters::PAGES)->group(function (): void {
    Route::get('/profiles', ListProfilesController::class)->name('profiles.profile.index');
    Route::get('/profiles/{profile}', ShowProfileController::class)->whereNumber('profile')->name('profiles.profile.show');
});
