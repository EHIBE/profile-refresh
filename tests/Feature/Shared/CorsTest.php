<?php

declare(strict_types=1);

use function Pest\Laravel\call;
use function Pest\Laravel\getJson;

it('grants no cross origin access to the api', function (): void {
    getJson('/api/v1/nowhere', ['Origin' => 'https://evil.example.com'])
        ->assertHeaderMissing('Access-Control-Allow-Origin')
        ->assertHeaderMissing('Access-Control-Allow-Credentials');
});

it('answers a preflight request without allowing the origin', function (): void {
    call('OPTIONS', '/api/v1/nowhere', server: [
        'HTTP_ORIGIN' => 'https://evil.example.com',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
    ])->assertHeaderMissing('Access-Control-Allow-Origin');
});
