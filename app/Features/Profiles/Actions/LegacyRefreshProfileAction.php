<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\DTOs\RefreshProfileData;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\LegacyLikesHandler;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Features\Upstream\Actions\Engines\ClassifyUpstreamResponseEngine;
use App\Features\Upstream\Actions\Engines\ParseProfilePayloadEngine;
use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Features\Upstream\DTOs\ClassifyResponseInput;
use App\Features\Upstream\DTOs\ParsedPayloadData;
use App\Features\Upstream\DTOs\ParsePayloadInput;
use App\Features\Upstream\DTOs\UpstreamResponseData;
use App\Features\Upstream\Enums\UpstreamOutcomeEnum;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(ProfilesAccess::REFRESH)]
final readonly class LegacyRefreshProfileAction
{
    private const int LEGACY_ATTEMPTS = 3;

    private const int BODY_MAX_BYTES = 65536;

    /**
     * @param  UpstreamProfileClient  $upstream  retried three times with no isolation, as the incident code did
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private UpstreamProfileClient $upstream,
        private ParseProfilePayloadEngine $parser,
        private ClassifyUpstreamResponseEngine $classifier,
        private LegacyLikesHandler $handler,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    /**
     * Refresh a profile the way the incident code did, recording the true outcome for the before run.
     *
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function execute(ActorData $actor, RefreshProfileData $input): void
    {
        $this->authorizer->authorize($actor, ProfilesAccess::REFRESH);

        $profile = Profile::query()->find($input->profile_id) ?? throw NotFoundException::for('profile');
        $response = $this->upstream->fetch($profile->username, self::LEGACY_ATTEMPTS);
        $parsed = $this->parse($profile->username, $response);
        $classification = $this->classifier->execute(new ClassifyResponseInput($response->status, $response->transport_failure, $parsed?->failure));

        $this->database->transaction(function () use ($profile, $response, $parsed, $classification, $input): void {
            $written_likes = $this->handler->handle($profile, $response);
            $is_true = $classification->outcome === UpstreamOutcomeEnum::Success
                && $parsed?->likes === $written_likes
                && ($profile->revision === null || $profile->revision < $parsed->revision);

            ProfileRefreshAttempt::query()->create([
                'profile_id' => $profile->id,
                'account_id' => $profile->account_id,
                'job_uuid' => $input->job_uuid,
                'attempt' => $input->attempt,
                'outcome' => $is_true ? RefreshOutcomeEnum::Success : RefreshOutcomeEnum::Corrupted,
                'http_status' => $response->status,
                'revision_seen' => $parsed?->revision,
                'payload_sha256' => hash('sha256', $response->body),
                'payload_bytes' => $response->body_bytes,
                'duration_ms' => $response->duration_ms,
                'peak_memory_bytes' => memory_get_peak_usage(true),
                'created_at' => $this->clock->now(),
            ]);
        });
    }

    /**
     * Parse a 2xx body with the fixed parser so the attempt row records the truth.
     */
    private function parse(string $username, UpstreamResponseData $response): ?ParsedPayloadData
    {
        if ($response->status === null || $response->status < 200 || $response->status > 299) {
            return null;
        }

        return $this->parser->execute(new ParsePayloadInput($response->body, $response->body_bytes, $response->truncated, $username, self::BODY_MAX_BYTES));
    }
}
