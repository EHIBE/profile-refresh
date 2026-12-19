<?php

declare(strict_types=1);

use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

it('tags every response with a fresh request id', function (): void {
    $first = get('/up')->assertOk()->headers->get('X-Request-Id');
    $second = get('/up')->headers->get('X-Request-Id');

    expect(Str::isUuid($first))->toBeTrue()
        ->and($second)->not->toBe($first);
});

it('ignores a request id sent by the client', function (): void {
    $request_id = get('/up', ['X-Request-Id' => 'client-chosen'])->headers->get('X-Request-Id');

    expect($request_id)->not->toBe('client-chosen');
});

it('puts the request id in problem responses', function (): void {
    Route::middleware('api')->get('api/v1/request-id-test', fn (): never => throw ForbiddenException::denied());

    $response = getJson('/api/v1/request-id-test');

    expect($response->json('request_id'))->toBe($response->headers->get('X-Request-Id'));
});
