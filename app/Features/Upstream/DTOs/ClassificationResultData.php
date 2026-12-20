<?php

declare(strict_types=1);

namespace App\Features\Upstream\DTOs;

use App\Features\Upstream\Enums\FailureCodeEnum;
use App\Features\Upstream\Enums\ParseFailureEnum;
use App\Features\Upstream\Enums\UpstreamOutcomeEnum;

final readonly class ClassificationResultData
{
    public function __construct(
        public UpstreamOutcomeEnum $outcome,
        public FailureCodeEnum|ParseFailureEnum|null $failure_code,
    ) {}
}
