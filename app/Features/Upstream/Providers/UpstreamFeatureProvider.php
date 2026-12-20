<?php

declare(strict_types=1);

namespace App\Features\Upstream\Providers;

use App\Features\Upstream\Actions\ProbeUpstreamAction;
use App\Features\Upstream\Console\ProbeUpstreamCommand;
use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Features\Upstream\DTOs\OnlyFansSettingsData;
use App\Features\Upstream\DTOs\UpstreamGuardSettingsData;
use App\Features\Upstream\Enums\UpstreamDriverEnum;
use App\Features\Upstream\Policies\UpstreamAccess;
use App\Features\Upstream\Policies\UpstreamPolicy;
use App\Features\Upstream\Support\GuardedUpstreamRequest;
use App\Features\Upstream\Support\HttpUpstreamProfileClient;
use App\Features\Upstream\Support\OnlyFansProfileClient;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class UpstreamFeatureProvider extends ServiceProvider
{
    private const array PLAIN_HTTP_ENVIRONMENTS = ['local', 'testing'];

    public function register(): void
    {
        $this->app->bind(UpstreamGuardSettingsData::class, fn (Application $app): UpstreamGuardSettingsData => new UpstreamGuardSettingsData(
            allowed_hosts: self::stringList($app->make(Repository::class)->array('upstream.allowed_hosts')),
            allows_plain_http: in_array($app->make(Repository::class)->get('app.env'), self::PLAIN_HTTP_ENVIRONMENTS, true),
            connect_timeout_seconds: $app->make(Repository::class)->integer('upstream.connect_timeout_seconds'),
            timeout_seconds: $app->make(Repository::class)->integer('upstream.timeout_seconds'),
            max_bytes: $app->make(Repository::class)->integer('refresh.body_max_bytes'),
        ));

        $this->app->bind(GuardedUpstreamRequest::class);

        $this->app->bind(HttpUpstreamProfileClient::class, fn (Application $app): HttpUpstreamProfileClient => new HttpUpstreamProfileClient(
            $app->make(GuardedUpstreamRequest::class),
            $app->make(Repository::class)->string('upstream.base_url'),
        ));

        $this->app->bind(OnlyFansProfileClient::class, fn (Application $app): OnlyFansProfileClient => new OnlyFansProfileClient(
            $app->make(GuardedUpstreamRequest::class),
            new OnlyFansSettingsData(
                driver: self::driver($app),
                enabled: $app->make(Repository::class)->boolean('upstream.onlyfans.enabled'),
                base_url: $app->make(Repository::class)->string('upstream.onlyfans.base_url'),
                session_cookie: $app->make(Repository::class)->string('upstream.onlyfans.session_cookie'),
                user_agent: $app->make(Repository::class)->string('upstream.onlyfans.user_agent'),
            ),
        ));

        $this->app->bind(UpstreamProfileClient::class, fn (Application $app): UpstreamProfileClient => self::driver($app) === UpstreamDriverEnum::OnlyFans
            ? $app->make(OnlyFansProfileClient::class)
            : $app->make(HttpUpstreamProfileClient::class));

        $this->app->when(ProbeUpstreamAction::class)
            ->needs('$body_max_bytes')
            ->give(fn (Application $app): int => $app->make(Repository::class)->integer('refresh.body_max_bytes'));
    }

    public function boot(Gate $gate): void
    {
        $this->commands([ProbeUpstreamCommand::class]);

        $gate->define(UpstreamAccess::PROBE, fn (?Authenticatable $user, ActorData $actor): bool => $this->app->make(UpstreamPolicy::class)->probe($user, $actor));
    }

    private static function driver(Application $app): UpstreamDriverEnum
    {
        return UpstreamDriverEnum::tryFrom($app->make(Repository::class)->string('upstream.driver')) ?? UpstreamDriverEnum::Fake;
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return list<string>
     */
    private static function stringList(array $values): array
    {
        return array_values(array_filter($values, is_string(...)));
    }
}
