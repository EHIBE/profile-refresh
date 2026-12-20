<?php

declare(strict_types=1);

namespace App\Features\Upstream\Actions;

use App\Features\Upstream\Actions\Engines\ClassifyUpstreamResponseEngine;
use App\Features\Upstream\Actions\Engines\ParseProfilePayloadEngine;
use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Features\Upstream\DTOs\ClassifyResponseInput;
use App\Features\Upstream\DTOs\ParsePayloadInput;
use App\Features\Upstream\DTOs\ProbeResultData;
use App\Features\Upstream\DTOs\ProbeUpstreamData;
use App\Features\Upstream\Exceptions\InvalidUsernameException;
use App\Features\Upstream\Exceptions\UpstreamDisabledException;
use App\Features\Upstream\Exceptions\UpstreamHostNotAllowedException;
use App\Features\Upstream\Policies\UpstreamAccess;
use App\Features\Upstream\Support\UpstreamAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\ForbiddenException;

#[RequiresAbility(UpstreamAccess::PROBE)]
final readonly class ProbeUpstreamAction
{
    /**
     * @param  int  $body_max_bytes  refresh.body_max_bytes
     */
    public function __construct(
        private UpstreamAuthorizer $authorizer,
        private UpstreamProfileClient $client,
        private ParseProfilePayloadEngine $parser,
        private ClassifyUpstreamResponseEngine $classifier,
        private int $body_max_bytes,
    ) {}

    /**
     * Fetch one profile once through the configured client and classify it without writing anything.
     *
     * @throws ForbiddenException
     * @throws InvalidUsernameException
     * @throws UpstreamDisabledException
     * @throws UpstreamHostNotAllowedException
     */
    public function execute(ActorData $actor, ProbeUpstreamData $input): ProbeResultData
    {
        $this->authorizer->authorize($actor, UpstreamAccess::PROBE);

        $response = $this->client->fetch($input->username);
        $is_success = $response->status !== null && $response->status >= 200 && $response->status <= 299;
        $parsed = $is_success ? $this->parser->execute(new ParsePayloadInput($response->body, $response->body_bytes, $response->truncated, $input->username, $this->body_max_bytes)) : null;
        $classification = $this->classifier->execute(new ClassifyResponseInput($response->status, $response->transport_failure, $parsed?->failure));

        return new ProbeResultData(
            $response->status,
            $classification->outcome,
            $classification->failure_code?->value,
            $response->body_bytes,
            hash('sha256', $response->body),
            $response->duration_ms,
        );
    }
}
