<?php

declare(strict_types=1);

use App\Features\Upstream\Actions\Engines\ParseProfilePayloadEngine;
use App\Features\Upstream\DTOs\ParsedPayloadData;
use App\Features\Upstream\DTOs\ParsePayloadInput;
use App\Features\Upstream\Enums\ParseFailureEnum;
use Tests\Support\UpstreamFixtures;

function parsePayload(string $body, bool $truncated = false): ParsedPayloadData
{
    return new ParseProfilePayloadEngine()->execute(new ParsePayloadInput($body, strlen($body), $truncated, 'madison420ivy', 65536));
}

/**
 * @param  array<string, mixed>  $profile
 * @param  array<string, mixed>  $top
 */
function payloadBody(array $profile, array $top = ['revision' => 12]): string
{
    return json_encode(['profile' => ['username' => 'madison420ivy', ...$profile], ...$top], JSON_THROW_ON_ERROR);
}

it('parses both formats and zero likes', function (string $file, int $likes, int $revision): void {
    $parsed = parsePayload(UpstreamFixtures::body($file));

    expect($parsed->failure)->toBeNull()
        ->and($parsed->likes)->toBe($likes)
        ->and($parsed->revision)->toBe($revision)
        ->and($parsed->username)->toBe('madison420ivy');
})->with([
    'parses the old format' => ['old_format_rev10.json', 120000, 10],
    'parses the new format' => ['new_format_rev11.json', 121000, 11],
    'accepts zero likes' => ['zero_likes.json', 0, 12],
]);

it('accepts equal likes in both locations', function (): void {
    expect(parsePayload(payloadBody(['likes' => 121000], ['likes' => 121000, 'revision' => 12]))->likes)->toBe(121000);
});

it('keeps a short string name and drops any other name', function (mixed $name, ?string $display_name): void {
    expect(parsePayload(payloadBody(['likes' => 1, 'name' => $name]))->display_name)->toBe($display_name);
})->with([
    'string' => ['Madison Ivy', 'Madison Ivy'],
    'too long' => [str_repeat('a', 256), null],
    'number' => [42, null],
]);

it('rejects bad likes', function (string $body, ParseFailureEnum $failure): void {
    $parsed = parsePayload($body);

    expect($parsed->failure)->toBe($failure)
        ->and($parsed->likes)->toBeNull();
})->with([
    'missing' => [UpstreamFixtures::body('missing_likes.json'), ParseFailureEnum::LikesMissing],
    'null' => [payloadBody(['likes' => null]), ParseFailureEnum::LikesMissing],
    'negative' => [UpstreamFixtures::body('negative_likes.json'), ParseFailureEnum::LikesNegative],
    'float' => [UpstreamFixtures::body('float_likes.json'), ParseFailureEnum::LikesNotInteger],
    'string' => [UpstreamFixtures::body('string_likes.json'), ParseFailureEnum::LikesNotInteger],
    'boolean' => [payloadBody(['likes' => true]), ParseFailureEnum::LikesNotInteger],
    'conflict' => [UpstreamFixtures::body('both_formats_conflict.json'), ParseFailureEnum::LikesConflict],
    'past int64' => ['{"profile":{"username":"madison420ivy","likes":9223372036854775808},"revision":12}', ParseFailureEnum::LikesNotInteger],
]);

it('rejects an oversized body', function (): void {
    expect(parsePayload(UpstreamFixtures::body('oversized.json'))->failure)->toBe(ParseFailureEnum::BodyTooLarge)
        ->and(parsePayload('{}', truncated: true)->failure)->toBe(ParseFailureEnum::BodyTooLarge);
});

it('rejects a top-level JSON list or scalar', function (string $body): void {
    expect(parsePayload($body)->failure)->toBe(ParseFailureEnum::NotObject);
})->with([
    'list' => ['[1,2,3]'],
    'string' => ['"madison420ivy"'],
    'null' => ['null'],
]);

it('rejects a missing revision', function (string $body): void {
    expect(parsePayload($body)->failure)->toBe(ParseFailureEnum::RevisionMissing);
})->with([
    'absent' => [payloadBody(['likes' => 1], [])],
    'null' => [payloadBody(['likes' => 1], ['revision' => null])],
]);

it('rejects a non-positive revision', function (int $revision): void {
    expect(parsePayload(payloadBody(['likes' => 1], ['revision' => $revision]))->failure)->toBe(ParseFailureEnum::RevisionNotPositive);
})->with([
    'zero' => [0],
    'negative' => [-1],
]);

it('rejects a non-integer revision', function (string $body): void {
    expect(parsePayload($body)->failure)->toBe(ParseFailureEnum::RevisionNotInteger);
})->with([
    'string' => [payloadBody(['likes' => 1], ['revision' => '11'])],
    'float' => ['{"profile":{"username":"madison420ivy","likes":1},"revision":11.0}'],
    'boolean' => [payloadBody(['likes' => 1], ['revision' => true])],
]);

it('rejects a body that is not JSON', function (string $body): void {
    expect(parsePayload($body)->failure)->toBe(ParseFailureEnum::NotJson);
})->with([
    'text' => [UpstreamFixtures::body('not_json.txt')],
    'empty' => [UpstreamFixtures::body('empty_body.txt')],
    'too deep' => [str_repeat('[', 20).str_repeat(']', 20)],
]);

it('rejects a username that does not match', function (string $body): void {
    expect(parsePayload($body)->failure)->toBe(ParseFailureEnum::UsernameMismatch);
})->with([
    'profile username' => [payloadBody(['likes' => 1, 'username' => 'other-handle'])],
    'top level username' => [json_encode(['username' => 'other-handle', 'likes' => 1, 'revision' => 12], JSON_THROW_ON_ERROR)],
]);

it('leaves out optional fields with an invalid value', function (string $field, mixed $invalid, mixed $valid): void {
    expect(parsePayload(payloadBody(['likes' => 1, $field => $invalid]))->details)->toBeEmpty()
        ->and(parsePayload(payloadBody(['likes' => 1, $field => $valid]))->details)->toBe([$field => $valid]);
})->with([
    'negative count' => ['posts_count', -1, 0],
    'string count' => ['subscribers_count', '5', 5],
    'negative price' => ['subscribe_price', -1, 9.99],
    'script url' => ['avatar_url', 'javascript:alert(1)', 'https://cdn.invalid/a.jpg'],
    'long text' => ['about', str_repeat('a', 5001), ''],
    'string flag' => ['is_verified', 'yes', false],
    'bad date' => ['joined_at', 'not a date', '2021-01-01T00:00:00Z'],
    'null text' => ['location', null, 'Synthetic City'],
]);
