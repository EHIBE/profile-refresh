<?php

declare(strict_types=1);

namespace App\Features\Upstream\Support;

use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Features\Upstream\DTOs\OnlyFansSettingsData;
use App\Features\Upstream\DTOs\UpstreamResponseData;
use App\Features\Upstream\Enums\UpstreamDriverEnum;
use App\Features\Upstream\Exceptions\UpstreamDisabledException;
use App\Features\Upstream\Exceptions\UpstreamHostNotAllowedException;

final readonly class OnlyFansProfileClient implements UpstreamProfileClient
{
    public function __construct(
        private GuardedUpstreamRequest $request,
        private OnlyFansSettingsData $settings,
    ) {}

    public function fetch(string $username, int $attempts = 1): UpstreamResponseData
    {
        if ($this->settings->driver !== UpstreamDriverEnum::OnlyFans || ! $this->settings->enabled) {
            throw UpstreamDisabledException::disabled();
        }

        if (! str_starts_with(strtolower($this->settings->base_url), 'https://')) {
            throw UpstreamHostNotAllowedException::forBaseUrl();
        }

        return $this->request->get($this->settings->base_url, $username, [
            'Cookie' => $this->settings->session_cookie,
            'User-Agent' => $this->settings->user_agent,
        ], $attempts);
    }
}
