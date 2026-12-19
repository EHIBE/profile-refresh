<?php

declare(strict_types=1);

use App\Features\Home\Http\Controllers\ShowHomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', ShowHomeController::class)->name('home.page.show');
