<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Models\Profile;
use App\Shared\Core\Clock;
use Illuminate\Database\Seeder;

final class ProfilesSeeder extends Seeder
{
    private const int DEMO_PROFILES_PER_ACCOUNT = 4;

    public function __construct(private readonly Clock $clock) {}

    public function run(): void
    {
        $busy = CustomerAccount::query()->firstOrCreate(['name' => 'Busy Agency'], ['is_heavy' => true]);
        $calm = CustomerAccount::query()->firstOrCreate(['name' => 'Calm Agency'], ['is_heavy' => false]);

        $madison = Profile::query()->firstOrCreate(
            ['account_id' => $calm->id, 'username' => 'madison420ivy'],
            ['display_name' => 'Madison Ivy'],
        );

        if ($madison->wasRecentlyCreated) {
            Profile::query()->whereKey($madison->id)->update([
                'likes' => 120000,
                'revision' => 10,
                'last_succeeded_at' => $this->clock->now(),
                'next_refresh_due_at' => null,
            ]);
        }

        foreach ([[$busy, 'busy'], [$calm, 'calm']] as [$account, $prefix]) {
            foreach (range(1, self::DEMO_PROFILES_PER_ACCOUNT) as $number) {
                Profile::query()->firstOrCreate(['account_id' => $account->id, 'username' => "{$prefix}-demo-{$number}"]);
            }
        }
    }
}
