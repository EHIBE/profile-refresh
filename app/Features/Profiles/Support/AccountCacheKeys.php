<?php

declare(strict_types=1);

namespace App\Features\Profiles\Support;

final class AccountCacheKeys
{
    public static function cooldown(int $account_id): string
    {
        return 'upstream:cooldown:'.$account_id;
    }

    public static function funnel(int $account_id): string
    {
        return 'upstream:funnel:'.$account_id;
    }
}
