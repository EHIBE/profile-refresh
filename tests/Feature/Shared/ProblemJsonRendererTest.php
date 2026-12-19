<?php

declare(strict_types=1);

use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function (): void {
    Route::middleware('api')->prefix('api/v1/problems-test')->group(function (): void {
        Route::get('forbidden', fn (): never => throw ForbiddenException::denied());
        Route::get('missing', fn (): never => throw NotFoundException::for('profile'));
        Route::get('invalid', fn (): never => throw ValidationException::withMessages(['name' => 'The name field is required.']));
        Route::get('throttled', fn (): never => throw new ThrottleRequestsException(headers: ['Retry-After' => 30]));
        Route::get('broken', fn (): never => throw new RuntimeException('secret database password leaked'));
    });

    Route::middleware('web')->get('problems-test/broken', fn (): never => throw ForbiddenException::denied());
});

it('renders a problem exception as problem json', function (): void {
    $response = getJson('/api/v1/problems-test/forbidden');

    $response->assertStatus(403)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertExactJson([
            'type' => 'http://localhost/problems/forbidden',
            'title' => 'Forbidden',
            'status' => 403,
            'detail' => 'This action is not allowed.',
            'request_id' => $response->headers->get('X-Request-Id'),
        ]);
});

it('keeps problem extensions in the body', function (): void {
    getJson('/api/v1/problems-test/missing')
        ->assertNotFound()
        ->assertJsonPath('detail', 'The requested profile was not found.')
        ->assertJsonPath('record', 'profile');
});

it('lists validation errors', function (): void {
    getJson('/api/v1/problems-test/invalid')
        ->assertUnprocessable()
        ->assertJsonPath('type', 'http://localhost/problems/validation_failed')
        ->assertJsonPath('errors.name.0', 'The name field is required.');
});

it('keeps the retry after header when rate limited', function (): void {
    getJson('/api/v1/problems-test/throttled')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After', '30')
        ->assertJsonPath('title', 'Rate limited');
});

it('hides internal error details', function (): void {
    config(['app.debug' => true]);

    $response = getJson('/api/v1/problems-test/broken')->assertInternalServerError();

    expect($response->content())->not->toContain('secret database password')
        ->and($response->content())->not->toContain('trace')
        ->and($response->json('detail'))->toBe('An unexpected error occurred.');
});

it('renders an unknown api route as a not found problem', function (): void {
    getJson('/api/v1/problems-test/nowhere')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('renders web errors with the framework error page', function (): void {
    get('/problems-test/broken')
        ->assertForbidden()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8');
});
