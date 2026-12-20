<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Models\Profile;
use App\Shared\Core\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
final class ProfileFactory extends Factory
{
    private const int TERMINAL_RETRY_SECONDS = 3600;

    #[\Override]
    protected $model = Profile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => CustomerAccount::factory(),
            'username' => fake()->unique()->regexify('[a-z0-9]{12}'),
            'display_name' => fake()->name().' (synthetic)',
        ];
    }

    public function neverSucceeded(): static
    {
        return $this->state(fn (): array => [
            'likes' => null,
            'revision' => null,
            'last_succeeded_at' => null,
            'next_refresh_due_at' => null,
        ]);
    }

    public function succeeded(int $likes, int $revision): static
    {
        return $this->state(fn (): array => [
            'likes' => $likes,
            'revision' => $revision,
            'last_attempted_at' => self::now(),
            'last_succeeded_at' => self::now(),
        ]);
    }

    public function failing(string $code): static
    {
        return $this->state(fn (): array => [
            'last_attempted_at' => self::now(),
            'last_failed_at' => self::now(),
            'last_failure_code' => $code,
            'consecutive_failures' => 1,
            'next_refresh_due_at' => self::now()->addSeconds(self::TERMINAL_RETRY_SECONDS),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'refresh_pending_since' => self::now(),
        ]);
    }

    public function dueNow(): static
    {
        return $this->state(fn (): array => [
            'refresh_pending_since' => null,
            'next_refresh_due_at' => self::now(),
        ]);
    }

    public function notDue(): static
    {
        return $this->state(fn (): array => [
            'refresh_pending_since' => null,
            'next_refresh_due_at' => self::now()->addDay(),
        ]);
    }

    private static function now(): CarbonImmutable
    {
        return app(Clock::class)->now();
    }
}
