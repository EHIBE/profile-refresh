<?php

declare(strict_types=1);

namespace App\Features\Workload\Actions;

use App\Features\Workload\Actions\Engines\FakeProfileEngine;
use App\Features\Workload\DTOs\FakeProfileInput;
use App\Features\Workload\DTOs\FakeProfileResponseData;
use App\Features\Workload\DTOs\FakeScenarioData;
use App\Features\Workload\DTOs\RenderFakeProfileData;
use App\Features\Workload\Enums\PayloadFormatEnum;
use App\Features\Workload\Policies\WorkloadAccess;
use App\Features\Workload\Support\FakeScenarioStore;
use App\Features\Workload\Support\WorkloadAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;

#[RequiresAbility(WorkloadAccess::FAKE)]
final readonly class RenderFakeProfileAction
{
    private const string SHOWCASE_USERNAME = 'madison420ivy';

    private const int DEMO_SEED = 2026;

    private const array JSON_HEADERS = ['Content-Type' => 'application/json'];

    private const int MICROSECONDS_PER_MILLISECOND = 1000;

    /**
     * @param  bool  $injects_latency  true only in the local environment, so tests never sleep
     */
    public function __construct(
        private WorkloadAuthorizer $authorizer,
        private FakeScenarioStore $scenarios,
        private FakeProfileEngine $engine,
        private Clock $clock,
        private bool $injects_latency,
    ) {}

    /**
     * Render the fake upstream response for a username under the active workload scenario.
     *
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function execute(ActorData $actor, RenderFakeProfileData $input): FakeProfileResponseData
    {
        $this->authorizer->authorize($actor, WorkloadAccess::FAKE);

        if ($input->username === self::SHOWCASE_USERNAME) {
            return $this->render(new FakeProfileInput(self::SHOWCASE_USERNAME, self::DEMO_SEED, 11, PayloadFormatEnum::New, 0, 0, 121000, 'Madison Ivy'));
        }

        if (preg_match('/\A(?:busy|calm)-demo-\d+\z/', $input->username) === 1) {
            return $this->render(new FakeProfileInput($input->username, self::DEMO_SEED, 1, PayloadFormatEnum::New, 0, 0));
        }

        $scenario = $this->scenarios->active();

        if (! $scenario instanceof FakeScenarioData || ! $scenario->servesRunUsername($input->username)) {
            throw NotFoundException::for('profile');
        }

        $now = $this->clock->now()->getTimestamp();

        if (str_starts_with($input->username, $scenario->rateLimitedPrefix()) && $now < $scenario->rate_limited_until) {
            return new FakeProfileResponseData(429, '', [...self::JSON_HEADERS, 'Retry-After' => (string) ($scenario->rate_limited_until - $now)]);
        }

        $revision = $this->scenarios->recordFetch($scenario->run_id, $input->username);

        return $this->render(new FakeProfileInput($input->username, $scenario->seed, $revision, $scenario->format, $scenario->latency_min_ms, $scenario->latency_max_ms));
    }

    /**
     * Build the engine body and inject the scenario latency where the environment allows it.
     */
    private function render(FakeProfileInput $input): FakeProfileResponseData
    {
        $result = $this->engine->execute($input);

        if ($this->injects_latency && $result->latency_ms > 0) {
            usleep($result->latency_ms * self::MICROSECONDS_PER_MILLISECOND);
        }

        return new FakeProfileResponseData(200, $result->body, self::JSON_HEADERS);
    }
}
