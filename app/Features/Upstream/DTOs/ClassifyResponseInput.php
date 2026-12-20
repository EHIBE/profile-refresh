<?php

declare(strict_types=1);

namespace App\Features\Upstream\DTOs;

use App\Features\Upstream\Enums\ParseFailureEnum;
use App\Features\Upstream\Enums\TransportFailureEnum;

final readonly class ClassifyResponseInput
{
    public function __construct(
        public ?int $status,
        public ?TransportFailureEnum $transport_failure,
        public ?ParseFailureEnum $parse_failure,
    ) {}
}
