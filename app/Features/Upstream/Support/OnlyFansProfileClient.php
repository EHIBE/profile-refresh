<?php

declare(strict_types=1);

namespace App\Features\Upstream\Support;

use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Features\Upstream\DTOs\OnlyFansSettingsData;
use App\Features\Upstream\DTOs\UpstreamResponseData;
use App\Features\Upstream\Enums\UpstreamDriverEnum;
use App\Features\Upstream\Exceptions\UpstreamDisabledException;
use App\Features\Upstream\Exceptions\UpstreamHostNotAllowedException;
use App\Shared\Core\Clock;

final readonly class OnlyFansProfileClient implements UpstreamProfileClient
{
    private const int JSON_DEPTH = 16;

    private const array FIELD_MAP = [
        'id' => 'id',
        'username' => 'username',
        'name' => 'name',
        'about' => 'about',
        'avatar' => 'avatar_url',
        'header' => 'header_url',
        'postsCount' => 'posts_count',
        'photosCount' => 'photos_count',
        'videosCount' => 'videos_count',
        'favoritedCount' => 'likes',
        'subscribersCount' => 'subscribers_count',
        'subscribePrice' => 'subscribe_price',
        'isVerified' => 'is_verified',
        'joinDate' => 'joined_at',
        'website' => 'website',
        'location' => 'location',
    ];

    public function __construct(
        private GuardedUpstreamRequest $request,
        private OnlyFansSettingsData $settings,
        private Clock $clock,
    ) {}

    /**
     * Fetch a live OnlyFans profile through the FansAPI public profile endpoint and return it in the new upstream format.
     *
     * @throws UpstreamDisabledException
     * @throws UpstreamHostNotAllowedException
     */
    public function fetch(string $username, int $attempts = 1): UpstreamResponseData
    {
        if ($this->settings->driver !== UpstreamDriverEnum::OnlyFans || ! $this->settings->enabled || $this->settings->api_key === '') {
            throw UpstreamDisabledException::disabled();
        }

        if (! str_starts_with(strtolower($this->settings->base_url), 'https://')) {
            throw UpstreamHostNotAllowedException::forBaseUrl();
        }

        $revision = $this->clock->now()->getTimestampMs();
        $response = $this->request->get($this->settings->base_url, $username, ['Authorization' => 'Bearer '.$this->settings->api_key], $attempts, ['fresh' => 'true']);

        return $response->status === 200 && ! $response->truncated ? self::normalized($response, $revision) : $response;
    }

    /**
     * Rename the provider fields and use the request start time as the revision, because the provider sends none. An unexpected body passes through for the parser to reject.
     */
    private static function normalized(UpstreamResponseData $response, int $revision): UpstreamResponseData
    {
        $decoded = json_decode($response->body, true, self::JSON_DEPTH);
        $data = is_array($decoded) ? ($decoded['data'] ?? null) : null;

        if (! is_array($data)) {
            return $response;
        }

        $profile = [];

        foreach (self::FIELD_MAP as $provider_field => $field) {
            $profile[$field] = $data[$provider_field] ?? null;
        }

        if (is_string($profile['username'])) {
            $profile['username'] = strtolower($profile['username']);
        }

        $body = json_encode(['profile' => $profile, 'revision' => $revision], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);

        return new UpstreamResponseData($response->status, $response->retry_after_seconds, $body, strlen($body), false, $response->duration_ms, null);
    }
}
