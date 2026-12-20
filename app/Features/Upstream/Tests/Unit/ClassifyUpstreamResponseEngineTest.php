<?php

declare(strict_types=1);

use App\Features\Upstream\Actions\Engines\ClassifyUpstreamResponseEngine;
use App\Features\Upstream\DTOs\ClassifyResponseInput;
use App\Features\Upstream\Enums\FailureCodeEnum;
use App\Features\Upstream\Enums\ParseFailureEnum;
use App\Features\Upstream\Enums\TransportFailureEnum;
use App\Features\Upstream\Enums\UpstreamOutcomeEnum;

it('classifies each status and failure', function (?int $status, ?TransportFailureEnum $transport_failure, ?ParseFailureEnum $parse_failure, UpstreamOutcomeEnum $outcome, FailureCodeEnum|ParseFailureEnum|null $failure_code): void {
    $result = new ClassifyUpstreamResponseEngine()->execute(new ClassifyResponseInput($status, $transport_failure, $parse_failure));

    expect($result->outcome)->toBe($outcome)
        ->and($result->failure_code)->toBe($failure_code);
})->with([
    'connect timeout' => [null, TransportFailureEnum::ConnectTimeout, null, UpstreamOutcomeEnum::Timeout, FailureCodeEnum::Timeout],
    'read timeout' => [null, TransportFailureEnum::ReadTimeout, null, UpstreamOutcomeEnum::Timeout, FailureCodeEnum::Timeout],
    'connection failed' => [null, TransportFailureEnum::ConnectionFailed, null, UpstreamOutcomeEnum::ServerError, FailureCodeEnum::ConnectionFailed],
    '200 parsed' => [200, null, null, UpstreamOutcomeEnum::Success, null],
    '299 parsed' => [299, null, null, UpstreamOutcomeEnum::Success, null],
    '200 parse failure' => [200, null, ParseFailureEnum::LikesMissing, UpstreamOutcomeEnum::Malformed, ParseFailureEnum::LikesMissing],
    '302' => [302, null, null, UpstreamOutcomeEnum::Malformed, FailureCodeEnum::RedirectRefused],
    '399' => [399, null, null, UpstreamOutcomeEnum::Malformed, FailureCodeEnum::RedirectRefused],
    '429' => [429, null, null, UpstreamOutcomeEnum::RateLimited, FailureCodeEnum::RateLimited],
    '401' => [401, null, null, UpstreamOutcomeEnum::Permanent, FailureCodeEnum::Unauthorized],
    '403' => [403, null, null, UpstreamOutcomeEnum::Permanent, FailureCodeEnum::Forbidden],
    '404' => [404, null, null, UpstreamOutcomeEnum::Permanent, FailureCodeEnum::NotFound],
    '410' => [410, null, null, UpstreamOutcomeEnum::Permanent, FailureCodeEnum::Gone],
    '400' => [400, null, null, UpstreamOutcomeEnum::Permanent, FailureCodeEnum::ClientError],
    '499' => [499, null, null, UpstreamOutcomeEnum::Permanent, FailureCodeEnum::ClientError],
    '500' => [500, null, null, UpstreamOutcomeEnum::ServerError, FailureCodeEnum::ServerError],
    '599' => [599, null, null, UpstreamOutcomeEnum::ServerError, FailureCodeEnum::ServerError],
]);
