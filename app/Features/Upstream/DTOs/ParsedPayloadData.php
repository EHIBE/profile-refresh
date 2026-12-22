<?php

declare(strict_types=1);

namespace App\Features\Upstream\DTOs;

use App\Features\Upstream\Enums\ParseFailureEnum;

final readonly class ParsedPayloadData
{
    /**
     * @param  array<string, bool|float|int|string>  $details  only the optional fields the response carried with a valid value
     */
    public function __construct(
        public string $username,
        public ?string $display_name,
        public ?int $likes,
        public ?int $revision,
        public ?ParseFailureEnum $failure,
        public array $details = [],
    ) {}

    public static function rejected(string $username, ParseFailureEnum $failure): self
    {
        return new self($username, null, null, null, $failure);
    }
}
