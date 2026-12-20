<?php

declare(strict_types=1);

namespace App\Features\Profiles\Support;

use App\Features\Profiles\Actions\Engines\RefreshIntervalEngine;
use App\Features\Profiles\DTOs\RefreshIntervalInput;
use App\Features\Profiles\Models\Profile;
use App\Features\Upstream\DTOs\UpstreamResponseData;
use App\Shared\Core\Clock;

final readonly class LegacyLikesHandler
{
    public function __construct(
        private Clock $clock,
        private RefreshIntervalEngine $intervals,
    ) {}

    public function handle(Profile $profile, UpstreamResponseData $response): int
    {
        $payload = json_decode($response->body, true);
        $likes = is_array($payload) ? ($payload['likes'] ?? 0) : 0;
        $written_likes = is_numeric($likes) ? (int) $likes : 0;
        $revision = is_array($payload) ? ($payload['revision'] ?? null) : null;
        $now = $this->clock->now();

        Profile::query()->whereKey($profile->id)->update([
            'likes' => $written_likes,
            'revision' => is_int($revision) ? $revision : null,
            'last_attempted_at' => $now,
            'last_succeeded_at' => $now,
            'next_refresh_due_at' => $now->addSeconds($this->intervals->execute(new RefreshIntervalInput($written_likes, $now->getTimestamp()))->interval_seconds),
            'refresh_pending_since' => null,
        ]);

        return $written_likes;
    }
}
