<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

it('creates immutable dates', function (): void {
    expect(Date::now())->toBeInstanceOf(CarbonImmutable::class);
});
