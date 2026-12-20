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

    /**
     * Decode one 2xx body once and keep only username, display name, likes and revision.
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
        );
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
