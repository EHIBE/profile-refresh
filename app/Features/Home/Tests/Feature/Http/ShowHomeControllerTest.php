<?php

declare(strict_types=1);

use function Pest\Laravel\get;

it('shows the welcome page to guests', function (): void {
    get(route('home.page.show'))
        ->assertOk()
        ->assertViewIs('home::welcome')
        ->assertSee(config()->string('app.name'));
});

it('serves the welcome page at the site root', function (): void {
    expect(route('home.page.show', absolute: false))->toBe('/');
});

it('answers unknown pages with not found', function (): void {
    get('/no-such-page')->assertNotFound();
});

it('refuses to change the welcome page', function (): void {
    Pest\Laravel\post('/')->assertMethodNotAllowed();
});
