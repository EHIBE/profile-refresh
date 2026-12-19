<?php

declare(strict_types=1);

it('renders the home page without script errors or console output', function (): void {
    visit('/')
        ->assertTitle(config()->string('app.name'))
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('renders the home page on a phone', function (): void {
    visit('/')
        ->on()->mobile()
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('renders the home page on a desktop', function (): void {
    visit('/')
        ->on()->desktop()
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});
