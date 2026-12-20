<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

use App\Features\Profiles\Models\CustomerAccount;

final readonly class CustomerAccountData
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $is_heavy,
    ) {}

    public static function fromModel(CustomerAccount $account): self
    {
        return new self($account->id, $account->name, $account->is_heavy);
    }
}
