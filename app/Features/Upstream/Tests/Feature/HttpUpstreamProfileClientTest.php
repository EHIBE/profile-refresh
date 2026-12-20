<?php

declare(strict_types=1);

use App\Features\Upstream\Actions\Engines\ClassifyUpstreamResponseEngine;
use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Features\Upstream\DTOs\ClassifyResponseInput;
use App\Features\Upstream\Enums\FailureCodeEnum;
use App\Features\Upstream\Enums\TransportFailureEnum;
use App\Features\Upstream\Enums\UpstreamOutcomeEnum;
use App\Features\Upstream\Exceptions\InvalidUsernameException;
use App\Features\Upstream\Exceptions\UpstreamHostNotAllowedException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Environment;
use Tests\Support\Thrown;
use Tests\Support\UpstreamFixtures;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

afterEach(function (): void {
    Environment::use('testing');
});

it('refuses unsafe requests and sets timeouts', function (string $base_url, string $username, string $exception): void {
    config(['upstream.base_url' => $base_url]);
    Http::fake();

    expect(fn (): mixed => app(UpstreamProfileClient::class)->fetch($username))->toThrow($exception);

    Http::assertNothingSent();
})->with([
    'host not allowlisted' => ['http://evil.test/fake-upstream', 'madison420ivy', UpstreamHostNotAllowedException::class],
    'allowlisted host on another port' => ['http://laravel.test:8080/fake-upstream', 'madison420ivy', UpstreamHostNotAllowedException::class],
    'ftp scheme' => ['ftp://laravel.test/fake-upstream', 'madison420ivy', UpstreamHostNotAllowedException::class],
    'path traversal' => ['http://laravel.test/fake-upstream', '../x', InvalidUsernameException::class],
    'space' => ['http://laravel.test/fake-upstream', 'madison 420ivy', InvalidUsernameException::class],
    'single dot' => ['http://laravel.test/fake-upstream', '.', InvalidUsernameException::class],
    'double dot' => ['http://laravel.test/fake-upstream', '..', InvalidUsernameException::class],
    'inner double dot' => ['http://laravel.test/fake-upstream', 'a..b', InvalidUsernameException::class],
    'leading dash' => ['http://laravel.test/fake-upstream', '-a', InvalidUsernameException::class],
    'trailing newline' => ['http://laravel.test/fake-upstream', "abc\n", InvalidUsernameException::class],
    'upper case' => ['http://laravel.test/fake-upstream', 'Madison420ivy', InvalidUsernameException::class],
    '65 characters' => ['http://laravel.test/fake-upstream', str_repeat('a', 65), InvalidUsernameException::class],
]);

it('refuses plain http outside local and testing', function (string $environment): void {
    Environment::use($environment);
    Http::fake();

    Thrown::by(fn (): mixed => app(UpstreamProfileClient::class)->fetch('madison420ivy'), UpstreamHostNotAllowedException::class);

    Http::assertNothingSent();
})->with(Environment::nonLocal());

it('does not follow a redirect and sends the D-14 timeouts', function (): void {
    $options = [];
    Http::fake(function (Request $request, array $request_options) use (&$options) {
        $options = $request_options;

        return Http::response('', 302, ['Location' => 'https://elsewhere.test/']);
    });

    $response = app(UpstreamProfileClient::class)->fetch('madison420ivy');

    $classification = new ClassifyUpstreamResponseEngine()->execute(new ClassifyResponseInput($response->status, $response->transport_failure, null));

    expect($response->status)->toBe(302)
        ->and($classification->outcome)->toBe(UpstreamOutcomeEnum::Malformed)
        ->and($classification->failure_code)->toBe(FailureCodeEnum::RedirectRefused)
        ->and($options)->toMatchArray(['connect_timeout' => 3, 'timeout' => 10, 'allow_redirects' => false, 'decode_content' => false, 'stream' => true]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://laravel.test/fake-upstream/profiles/madison420ivy'
        && $request->header('Accept-Encoding') === ['identity']);
});

it('returns statuses, Retry-After and transport failures without throwing', function (): void {
    Http::fake(['laravel.test/*' => Http::sequence()
        ->push(UpstreamFixtures::body('new_format_rev11.json'), 200)
        ->push('', 429, ['Retry-After' => '30'])
        ->push('', 500)
        ->pushFailedConnection('cURL error 28: Connection timed out after 3001 milliseconds')
        ->pushFailedConnection('cURL error 28: Operation timed out after 10000 milliseconds with 0 bytes received')
        ->pushFailedConnection('cURL error 7: Failed to connect to laravel.test port 80: Connection refused'),
    ]);

    $client = app(UpstreamProfileClient::class);
    $responses = array_map(fn (int $call): mixed => $client->fetch('madison420ivy'), range(1, 6));

    expect($responses[0]->status)->toBe(200)
        ->and($responses[0]->body)->toBe(UpstreamFixtures::body('new_format_rev11.json'))
        ->and($responses[0]->body_bytes)->toBe(strlen(UpstreamFixtures::body('new_format_rev11.json')))
        ->and($responses[0]->transport_failure)->toBeNull()
        ->and($responses[1]->status)->toBe(429)
        ->and($responses[1]->retry_after_seconds)->toBe(30)
        ->and($responses[2]->status)->toBe(500)
        ->and($responses[2]->retry_after_seconds)->toBeNull()
        ->and($responses[3]->status)->toBeNull()
        ->and($responses[3]->transport_failure)->toBe(TransportFailureEnum::ConnectTimeout)
        ->and($responses[4]->transport_failure)->toBe(TransportFailureEnum::ReadTimeout)
        ->and($responses[5]->transport_failure)->toBe(TransportFailureEnum::ConnectionFailed);
});
