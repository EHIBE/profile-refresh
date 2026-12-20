<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class ProfileListPageData
{
    /**
     * @param  list<ProfileListItemData>  $items
     */
    public function __construct(
        public ?string $q,
        public array $items,
        public ?string $next_page_url,
        public ?string $prev_page_url,
    ) {}
}
