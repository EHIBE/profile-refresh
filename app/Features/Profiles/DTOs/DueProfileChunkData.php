<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class DueProfileChunkData
{
    /**
     * @param  array<int, int>  $account_ids  account id by profile id
     */
    public function __construct(public array $account_ids) {}
}
