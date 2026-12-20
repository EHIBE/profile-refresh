<?php

declare(strict_types=1);

namespace App\Features\Upstream\DTOs;

use App\Features\Upstream\Enums\ParseFailureEnum;

final readonly class ParsedPayloadData
{
    public function __construct(
        public string $username,
        public ?string $display_name,
        public ?int $likes,
        public ?int $revision,
        public ?ParseFailureEnum $failure,
    ) {}

    public static function rejected(string $username, ParseFailureEnum $failure): self
    {
        return new self($username, null, null, null, $failure);
    }
}
