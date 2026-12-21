<?php

declare(strict_types=1);

it('points inertia at the Pages folder with its exact case', function (): void {
    expect(config('inertia.pages.paths'))->toBe([resource_path('js/Pages')])
        ->and(scandir(resource_path('js')))->toContain('Pages');
});
