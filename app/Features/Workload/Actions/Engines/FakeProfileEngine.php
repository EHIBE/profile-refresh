<?php

declare(strict_types=1);

namespace App\Features\Workload\Actions\Engines;

use App\Features\Workload\DTOs\FakeProfileInput;
use App\Features\Workload\DTOs\FakeProfileResult;
use App\Features\Workload\Enums\PayloadFormatEnum;

final readonly class FakeProfileEngine
{
    private const int LIKES_MODULUS = 300000;

    private const int ID_MODULUS = 100000000;

    /**
     * Build the deterministic fake upstream body for a username and seed.
     */
    public function execute(FakeProfileInput $input): FakeProfileResult
    {
        $likes = $input->likes ?? crc32($input->seed.$input->username) % self::LIKES_MODULUS;
        $latency_span = max(0, $input->latency_max_ms - $input->latency_min_ms) + 1;
        $latency_ms = $input->latency_min_ms + crc32('latency'.$input->seed.$input->username) % $latency_span;
        $profile = $this->profile($input, $likes);

        $payload = $input->format === PayloadFormatEnum::Old
            ? [...$profile, 'revision' => $input->revision]
            : ['profile' => $profile, 'revision' => $input->revision];

        return new FakeProfileResult(
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $likes,
            $latency_ms,
        );
    }

    /**
     * @return array<string, int|string|bool>
     */
    private function profile(FakeProfileInput $input, int $likes): array
    {
        $id = crc32($input->username) % self::ID_MODULUS;

        return [
            'id' => $id,
            'username' => $input->username,
            'name' => $input->display_name ?? $input->username,
            'about' => 'Synthetic profile.',
            'avatar_url' => "https://fake-upstream.invalid/avatars/{$id}.jpg",
            'header_url' => "https://fake-upstream.invalid/headers/{$id}.jpg",
            'posts_count' => $id % 500,
            'photos_count' => $id % 400,
            'videos_count' => $id % 100,
            'likes' => $likes,
            'subscribers_count' => $id % 10000,
            'is_verified' => $id % 2 === 0,
            'joined_at' => '2021-01-01T00:00:00Z',
        ];
    }
}
