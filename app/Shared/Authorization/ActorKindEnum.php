<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

enum ActorKindEnum: string
{
    case System = 'system';
    case User = 'user';
    case Guest = 'guest';
}
