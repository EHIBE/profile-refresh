<?php

declare(strict_types=1);

use App\Features\Profiles\Models\Profile;
use App\Shared\Core\Clock;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\FrozenClock;
use Tests\Support\RefreshJobs;

const LOG_CONTEXT_KEYS = ['request_id', 'account_id', 'profile_id', 'job_uuid', 'attempt', 'outcome', 'http_status', 'duration_ms', 'revision_seen', 'peak_memory_bytes', 'mode'];

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Http::preventStrayRequests();
    $path = storage_path('framework/testing/refresh-'.getmypid().'.log');
    File::ensureDirectoryExists(dirname($path));
    File::delete($path);
    config(['logging.channels.refresh.path' => $path, 'logging.channels.single.path' => $path]);
    Log::forgetChannel('refresh');
    Log::forgetChannel('single');
});

/**
 * @return list<array<string, mixed>>
 */
function refreshLogLines(): array
{
    $path = config()->string('logging.channels.refresh.path');
    $lines = is_file($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

    $decoded = [];

    foreach ($lines === false ? [] : $lines as $line) {
        $values = json_decode($line, true, 32, JSON_THROW_ON_ERROR);
        $decoded[] = is_array($values) ? array_filter($values, is_string(...), ARRAY_FILTER_USE_KEY) : [];
    }

    return $decoded;
}

it('puts every context key on every refresh line', function (): void {
    Http::fake(['laravel.test/*' => fn (): PromiseInterface => Http::response('', 429, ['Retry-After' => '30'])]);
    $profile = Profile::factory()->succeeded(120000, 10)->pending()->create(['username' => 'madison420ivy']);

    RefreshJobs::runThroughMiddleware(RefreshJobs::for($profile));
    $lines = refreshLogLines();

    expect(array_column($lines, 'message'))->toBe(['refresh.attempt', 'refresh.cooldown_set', 'refresh.released']);

    foreach ($lines as $line) {
        expect(data_get($line, 'context'))->toBeArray()->toHaveKeys(LOG_CONTEXT_KEYS)
            ->and(data_get($line, 'context.profile_id'))->toBe($profile->id)
            ->and(data_get($line, 'context.outcome'))->toBe('rate_limited')
            ->and(data_get($line, 'context.http_status'))->toBe(429)
            ->and(data_get($line, 'context.mode'))->toBe('fixed');
    }

    expect(data_get($lines[2], 'context.delay_seconds'))->toBeInt()
        ->and(data_get($lines[1], 'context.cooldown_seconds'))->toBe(data_get($lines[2], 'context.delay_seconds'));
});

it('never logs a secret on any channel', function (): void {
    $sentinels = ['cookie-sentinel-4f2a9c', 'signing-sentinel-77de01', 'token-sentinel-81b3e0'];
    config([
        'upstream.onlyfans.session_cookie' => 'session='.$sentinels[0].'; path=/',
        'upstream.onlyfans.signing_rules_sha256' => $sentinels[1],
        'upstream.onlyfans.user_id' => $sentinels[2],
    ]);
    Http::fake(['laravel.test/*' => fn (): PromiseInterface => Http::response('', 401)]);
    $profile = Profile::factory()->succeeded(120000, 10)->pending()->create(['username' => 'madison420ivy']);

    RefreshJobs::runThroughMiddleware(RefreshJobs::for($profile));
    report(new RuntimeException('unexpected failure near '.$sentinels[0].' and '.$sentinels[2]));
    Log::channel('refresh')->warning('refresh.failed', ['headers' => ['Cookie' => $sentinels[0]], 'note' => 'embedded'.$sentinels[1].'value']);

    $written = (string) file_get_contents(config()->string('logging.channels.refresh.path'));

    expect($written)->toContain('refresh.attempt')->toContain('unexpected failure near');

    foreach ($sentinels as $sentinel) {
        expect($written)->not->toContain($sentinel);
    }
});
