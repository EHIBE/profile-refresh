<?php

declare(strict_types=1);

namespace App\Features\Upstream\Actions\Engines;

use App\Features\Upstream\DTOs\ClassificationResultData;
use App\Features\Upstream\DTOs\ClassifyResponseInput;
use App\Features\Upstream\Enums\FailureCodeEnum;
use App\Features\Upstream\Enums\ParseFailureEnum;
use App\Features\Upstream\Enums\TransportFailureEnum;
use App\Features\Upstream\Enums\UpstreamOutcomeEnum;

final readonly class ClassifyUpstreamResponseEngine
{
    /**
     * Map one upstream response or transport failure to its outcome and failure code.
     */
    public function execute(ClassifyResponseInput $input): ClassificationResultData
    {
        $status = $input->status;

        return match (true) {
            $input->transport_failure === TransportFailureEnum::ConnectTimeout,
            $input->transport_failure === TransportFailureEnum::ReadTimeout => new ClassificationResultData(UpstreamOutcomeEnum::Timeout, FailureCodeEnum::Timeout),
            $status === null => new ClassificationResultData(UpstreamOutcomeEnum::ServerError, FailureCodeEnum::ConnectionFailed),
            $status >= 200 && $status <= 299 => $input->parse_failure instanceof ParseFailureEnum
                ? new ClassificationResultData(UpstreamOutcomeEnum::Malformed, $input->parse_failure)
                : new ClassificationResultData(UpstreamOutcomeEnum::Success, null),
            $status >= 300 && $status <= 399 => new ClassificationResultData(UpstreamOutcomeEnum::Malformed, FailureCodeEnum::RedirectRefused),
            $status === 429 => new ClassificationResultData(UpstreamOutcomeEnum::RateLimited, FailureCodeEnum::RateLimited),
            $status >= 400 && $status <= 499 => new ClassificationResultData(UpstreamOutcomeEnum::Permanent, match ($status) {
                401 => FailureCodeEnum::Unauthorized,
                403 => FailureCodeEnum::Forbidden,
                404 => FailureCodeEnum::NotFound,
                410 => FailureCodeEnum::Gone,
                default => FailureCodeEnum::ClientError,
            }),
            default => new ClassificationResultData(UpstreamOutcomeEnum::ServerError, FailureCodeEnum::ServerError),
        };
    }
}
