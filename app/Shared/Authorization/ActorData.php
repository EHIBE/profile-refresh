<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

final readonly class ActorData
{
    private function __construct(public ?int $id) {}

    public static function user(int $id): self
    {
        return new self($id);
    }

    public static function system(): self
    {
        return new self(null);
    }

    public function isSystem(): bool
    {
        return $this->id === null;
    }
}
