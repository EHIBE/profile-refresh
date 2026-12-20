<?php

declare(strict_types=1);

use function Pest\Laravel\post;

it('requires a CSRF token', function (): void {
    config(['app.env' => 'local']);
    app()->detectEnvironment(fn (): string => 'local');

    post(route('workload.run.store'), ['mode' => 'fixed'])->assertStatus(419);
});
