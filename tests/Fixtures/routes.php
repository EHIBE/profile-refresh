<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get('route-group-fixture', fn (): string => 'fixture')->name('fixture.route.show');
