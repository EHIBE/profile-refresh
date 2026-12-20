<?php

declare(strict_types=1);

namespace App\Features\Profiles\Policies;

final class ProfilesAccess
{
    public const string VIEW = 'profiles.view';

    public const string REFRESH = 'profiles.refresh';

    public const string MANAGE = 'profiles.manage';
}
