<?php

declare(strict_types=1);

namespace App\Features\Upstream\Enums;

enum UpstreamDriverEnum: string
{
    case Fake = 'fake';
    case OnlyFans = 'onlyfans';
}
