<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Profiles\Models\CustomerAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerAccount>
 */
final class CustomerAccountFactory extends Factory
{
    #[\Override]
    protected $model = CustomerAccount::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' (synthetic)',
            'is_heavy' => false,
        ];
    }

    public function heavy(): static
    {
        return $this->state(fn (): array => [
            'is_heavy' => true,
        ]);
    }
}
