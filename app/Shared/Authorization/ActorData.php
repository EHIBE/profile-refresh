<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

final readonly class ActorData
{
    private function __construct(public ActorKindEnum $kind, public ?int $id) {}

    public static function user(int $id): self
    {
        return new self(ActorKindEnum::User, $id);
    }

    public static function system(): self
    {
        return new self(ActorKindEnum::System, null);
    }

    public static function guest(): self
    {
        return new self(ActorKindEnum::Guest, null);
    }

    public function isSystem(): bool
    {
        return $this->kind === ActorKindEnum::System;
    }
}
