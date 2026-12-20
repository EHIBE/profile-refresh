<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

use App\Features\Profiles\Enums\RefreshHandlerEnum;

final readonly class ClaimProfilesData
{
    /**
     * @param  list<int>|null  $account_ids  null claims every allowed account
     */
    public function __construct(
        public ?array $account_ids,
        public RefreshHandlerEnum $handler,
        public ?int $seed,
        public ?string $request_id,
    ) {}
}
