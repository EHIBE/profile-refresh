<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\Actions\Engines\RefreshIntervalEngine;
use App\Features\Profiles\DTOs\RefreshIntervalInput;
use App\Features\Profiles\DTOs\RefreshProfileData;
use App\Features\Profiles\DTOs\RefreshResultData;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Events\ProfileRefreshFailed;
use App\Features\Profiles\Events\ProfileRefreshSucceeded;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Features\Upstream\Actions\Engines\ClassifyUpstreamResponseEngine;
use App\Features\Upstream\Actions\Engines\ParseProfilePayloadEngine;
use App\Features\Upstream\DTOs\ClassificationResultData;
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
use App\Shared\Logging\RedactSecretsProcessor;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;

#[RequiresAbility(ProfilesAccess::REFRESH)]
final readonly class RefreshProfileAction
{
    private const int EXCERPT_BYTES = 512;

    private const array APPLIED_OUTCOMES = [RefreshOutcomeEnum::Success, RefreshOutcomeEnum::Duplicate, RefreshOutcomeEnum::Stale];

    private const int TERMINAL_RETRY_SECONDS = 3600;

    private const array TERMINAL_OUTCOMES = [UpstreamOutcomeEnum::Malformed, UpstreamOutcomeEnum::Permanent];

    private const array TRANSIENT_OUTCOMES = [RefreshOutcomeEnum::ServerError, RefreshOutcomeEnum::Timeout];

    /**
     * @param  int  $body_max_bytes  refresh.body_max_bytes, injected by the feature provider
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private ParseProfilePayloadEngine $parser,
        private ClassifyUpstreamResponseEngine $classifier,
        private RefreshIntervalEngine $intervals,
        private ConnectionInterface $database,
        private Dispatcher $events,
        private Clock $clock,
        private RedactSecretsProcessor $redactor,
        private int $body_max_bytes,
    ) {}

    /**
     * Apply one upstream response through the revision guard and record the attempt in the same transaction.
     *
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function execute(ActorData $actor, RefreshProfileData $input): RefreshResultData
    {
        $this->authorizer->authorize($actor, ProfilesAccess::REFRESH);

        $profile = Profile::query()->find($input->profile_id) ?? throw NotFoundException::for('profile');
        $response = $input->response;
        $parsed = $this->parse($profile->username, $response);
        $classification = $this->classifier->execute(new ClassifyResponseInput($response->status, $response->transport_failure, $parsed?->failure));

        return $this->database->transaction(function () use ($profile, $input, $parsed, $classification): RefreshResultData {
            $now = $this->clock->now();
            $outcome = $classification->outcome === UpstreamOutcomeEnum::Success && $parsed instanceof ParsedPayloadData
                ? $this->applySuccess($profile, $parsed, $now)
                : $this->applyFailure($profile, $input->response, $classification, $now);

            $this->recordAttempt($profile, $input, $parsed, $outcome, $now);

            return new RefreshResultData(
                $outcome,
                $classification->failure_code?->value,
                $input->response->retry_after_seconds,
                $this->countAttempts($profile, $input->job_uuid, [$outcome]) - 1,
                $this->countAttempts($profile, $input->job_uuid, self::TRANSIENT_OUTCOMES),
                $parsed?->revision,
            );
        });
    }

    /**
     * Write a valid payload only when its revision is newer, else record duplicate or stale without touching the data. Fields the payload leaves out keep their stored value.
     */
    private function applySuccess(Profile $profile, ParsedPayloadData $parsed, CarbonImmutable $now): RefreshOutcomeEnum
    {
        $likes = $parsed->likes ?? 0;
        $revision = $parsed->revision ?? 0;

        $stored = Profile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail(['likes', 'revision', 'display_name', 'details']);

        $affected = Profile::query()->whereKey($profile->id)
            ->where(fn (Builder $query): Builder => $query->whereNull('revision')->orWhere('revision', '<', $revision))
            ->update([
                'likes' => $likes,
                'revision' => $revision,
                'display_name' => $parsed->display_name ?? $stored->display_name,
                'details' => [...$stored->details ?? [], ...$parsed->details],
                'last_attempted_at' => $now,
                'last_succeeded_at' => $now,
                'consecutive_failures' => 0,
                'next_refresh_due_at' => $this->nextDue($likes, $now),
                'refresh_pending_since' => null,
            ]);

        if ($affected === 1) {
            $this->events->dispatch(new ProfileRefreshSucceeded($profile->id, $profile->account_id, $likes, $revision));

            return RefreshOutcomeEnum::Success;
        }

        Profile::query()->whereKey($profile->id)->update([
            'last_attempted_at' => $now,
            'next_refresh_due_at' => $this->nextDue($stored->likes ?? 0, $now),
            'refresh_pending_since' => null,
        ]);

        return $stored->revision === $revision ? RefreshOutcomeEnum::Duplicate : RefreshOutcomeEnum::Stale;
    }

    /**
     * Record a failure on the state columns without ever writing likes or revision.
     */
    private function applyFailure(Profile $profile, UpstreamResponseData $response, ClassificationResultData $classification, CarbonImmutable $now): RefreshOutcomeEnum
    {
        $outcome = RefreshOutcomeEnum::from($classification->outcome->value);
        $terminal = in_array($classification->outcome, self::TERMINAL_OUTCOMES, true);
        $failure_code = $classification->failure_code?->value;
        $columns = [
            'last_attempted_at' => $now,
            'last_failed_at' => $now,
            'last_failure_code' => $failure_code,
            'last_failure_detail' => self::failureDetail($outcome, $failure_code, $response),
        ];

        if ($terminal) {
            $columns['next_refresh_due_at'] = $now->addSeconds(self::TERMINAL_RETRY_SECONDS);
            $columns['refresh_pending_since'] = null;
        }

        Profile::query()->whereKey($profile->id)->increment('consecutive_failures', 1, $columns);

        $this->events->dispatch(new ProfileRefreshFailed($profile->id, $profile->account_id, $outcome, $failure_code, $terminal));

        return $outcome;
    }

    /**
     * Insert the append-only attempt row with the payload hash, size and a redacted excerpt, never the whole body.
     */
    private function recordAttempt(Profile $profile, RefreshProfileData $input, ?ParsedPayloadData $parsed, RefreshOutcomeEnum $outcome, CarbonImmutable $now): void
    {
        ProfileRefreshAttempt::query()->create([
            'profile_id' => $profile->id,
            'account_id' => $profile->account_id,
            'job_uuid' => $input->job_uuid,
            'attempt' => $input->attempt,
            'outcome' => $outcome,
            'http_status' => $input->response->status,
            'revision_seen' => $parsed?->revision,
            'payload_sha256' => hash('sha256', $input->response->body),
            'payload_bytes' => $input->response->body_bytes,
            'payload_excerpt' => $this->excerpt($input->response, $outcome),
            'duration_ms' => $input->response->duration_ms,
            'peak_memory_bytes' => memory_get_peak_usage(true),
            'created_at' => $now,
        ]);
    }

    /**
     * Keep the first 512 bytes of a failed body after redaction, cut on a UTF-8 boundary with invalid bytes replaced. Success, duplicate and stale keep none.
     */
    private function excerpt(UpstreamResponseData $response, RefreshOutcomeEnum $outcome): ?string
    {
        if (in_array($outcome, self::APPLIED_OUTCOMES, true) || $response->body === '') {
            return null;
        }

        return mb_scrub(mb_strcut($this->redactor->scrubText($response->body), 0, self::EXCERPT_BYTES, 'UTF-8'), 'UTF-8');
    }

    /**
     * Count this job's attempt rows with the given outcomes. Inline runs without a job uuid count together.
     *
     * @param  list<RefreshOutcomeEnum>  $outcomes
     */
    private function countAttempts(Profile $profile, ?string $job_uuid, array $outcomes): int
    {
        return ProfileRefreshAttempt::query()
            ->where('profile_id', $profile->id)
            ->when($job_uuid === null, fn (Builder $query): Builder => $query->whereNull('job_uuid'), fn (Builder $query): Builder => $query->where('job_uuid', $job_uuid))
            ->whereIn('outcome', $outcomes)
            ->count();
    }

    /**
     * Parse a 2xx body once. Other statuses never reach the parser.
     */
    private function parse(string $username, UpstreamResponseData $response): ?ParsedPayloadData
    {
        if ($response->status === null || $response->status < 200 || $response->status > 299) {
            return null;
        }

        return $this->parser->execute(new ParsePayloadInput($response->body, $response->body_bytes, $response->truncated, $username, $this->body_max_bytes));
    }

    /**
     * Compute the next due time from likes, with now as the last success.
     */
    private function nextDue(int $likes, CarbonImmutable $now): CarbonImmutable
    {
        return $now->addSeconds($this->intervals->execute(new RefreshIntervalInput($likes, $now->getTimestamp()))->interval_seconds);
    }

    /**
     * Describe a failure from its outcome, code, status and transport detail, never from body text.
     */
    private static function failureDetail(RefreshOutcomeEnum $outcome, ?string $failure_code, UpstreamResponseData $response): string
    {
        return implode(' ', array_filter([
            $outcome->value,
            $failure_code,
            $response->status === null ? null : 'status '.$response->status,
            $response->retry_after_seconds === null ? null : 'retry_after '.$response->retry_after_seconds,
            $response->transport_failure?->value,
        ], fn (?string $part): bool => $part !== null));
    }
}
