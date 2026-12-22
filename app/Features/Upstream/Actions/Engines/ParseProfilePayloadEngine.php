<?php

declare(strict_types=1);

namespace App\Features\Upstream\Actions\Engines;

use App\Features\Upstream\DTOs\ParsedPayloadData;
use App\Features\Upstream\DTOs\ParsePayloadInput;
use App\Features\Upstream\Enums\ParseFailureEnum;
use JsonException;
use stdClass;

final readonly class ParseProfilePayloadEngine
{
    private const int JSON_DEPTH = 16;

    private const int DISPLAY_NAME_MAX_LENGTH = 255;

    private const int TEXT_MAX_LENGTH = 5000;

    private const int URL_MAX_LENGTH = 2048;

    private const array DETAIL_KINDS = [
        'id' => 'count',
        'about' => 'text',
        'avatar_url' => 'url',
        'header_url' => 'url',
        'posts_count' => 'count',
        'photos_count' => 'count',
        'videos_count' => 'count',
        'subscribers_count' => 'count',
        'subscribe_price' => 'price',
        'is_verified' => 'flag',
        'joined_at' => 'date',
        'website' => 'text',
        'location' => 'text',
    ];

    /**
     * Decode one 2xx body once and keep only the allowlisted profile fields.
     */
    public function execute(ParsePayloadInput $input): ParsedPayloadData
    {
        $username = $input->requested_username;

        if ($input->truncated || $input->body_bytes > $input->max_bytes) {
            return ParsedPayloadData::rejected($username, ParseFailureEnum::BodyTooLarge);
        }

        try {
            $decoded = json_decode($input->body, false, self::JSON_DEPTH, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return ParsedPayloadData::rejected($username, ParseFailureEnum::NotJson);
        }

        if (! $decoded instanceof stdClass) {
            return ParsedPayloadData::rejected($username, ParseFailureEnum::NotObject);
        }

        $top = get_object_vars($decoded);
        $profile = ($top['profile'] ?? null) instanceof stdClass ? get_object_vars($top['profile']) : [];
        $failure = self::failure($top, $profile, $username);

        if ($failure instanceof ParseFailureEnum) {
            return ParsedPayloadData::rejected($username, $failure);
        }

        $likes = $top['likes'] ?? $profile['likes'];
        $revision = $top['revision'];
        $name = $profile['name'] ?? $top['name'] ?? null;

        return new ParsedPayloadData(
            $username,
            is_string($name) && mb_strlen($name) <= self::DISPLAY_NAME_MAX_LENGTH ? $name : null,
            is_int($likes) ? $likes : null,
            is_int($revision) ? $revision : null,
            null,
            self::details([...$top, ...$profile]),
        );
    }

    /**
     * Keep each allowlisted optional field that has a valid value. A missing or invalid one is left out, so it never erases stored data.
     *
     * @param  array<array-key, mixed>  $source
     * @return array<string, bool|float|int|string>
     */
    private static function details(array $source): array
    {
        $details = [];

        foreach (self::DETAIL_KINDS as $field => $kind) {
            $value = $source[$field] ?? null;
            $kept = match (true) {
                $kind === 'count' && is_int($value) && $value >= 0 => $value,
                $kind === 'price' && (is_int($value) || is_float($value)) && $value >= 0 => $value,
                $kind === 'flag' && is_bool($value) => $value,
                $kind === 'url' && is_string($value) && str_starts_with($value, 'https://') && strlen($value) <= self::URL_MAX_LENGTH => $value,
                $kind === 'date' && is_string($value) && strtotime($value) !== false => $value,
                $kind === 'text' && is_string($value) && mb_strlen($value) <= self::TEXT_MAX_LENGTH => $value,
                default => null,
            };

            if ($kept !== null) {
                $details[$field] = $kept;
            }
        }

        return $details;
    }

    /**
     * @param  array<array-key, mixed>  $top
     * @param  array<array-key, mixed>  $profile
     */
    private static function failure(array $top, array $profile, string $username): ?ParseFailureEnum
    {
        foreach ([$top['username'] ?? null, $profile['username'] ?? null] as $claimed_username) {
            if ($claimed_username !== null && $claimed_username !== $username) {
                return ParseFailureEnum::UsernameMismatch;
            }
        }

        $likes = array_values(array_filter([$top['likes'] ?? null, $profile['likes'] ?? null], fn (mixed $value): bool => $value !== null));
        $revision = $top['revision'] ?? null;

        return match (true) {
            $likes === [] => ParseFailureEnum::LikesMissing,
            array_filter($likes, fn (mixed $value): bool => ! is_int($value)) !== [] => ParseFailureEnum::LikesNotInteger,
            min($likes) < 0 => ParseFailureEnum::LikesNegative,
            count($likes) > 1 && $likes[0] !== $likes[1] => ParseFailureEnum::LikesConflict,
            $revision === null => ParseFailureEnum::RevisionMissing,
            ! is_int($revision) => ParseFailureEnum::RevisionNotInteger,
            $revision <= 0 => ParseFailureEnum::RevisionNotPositive,
            default => null,
        };
    }
}
