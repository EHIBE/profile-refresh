<?php

declare(strict_types=1);

namespace App\Features\Profiles\Console;

use App\Features\Profiles\Actions\CooldownAccountAction;
use App\Features\Profiles\DTOs\CooldownAccountData;
use App\Shared\Authorization\ActorData;
use Illuminate\Console\Command;

final class CooldownAccountCommand extends Command
{
    #[\Override]
    protected $signature = 'profiles:cooldown {account_id : Customer account id} {seconds : Cooldown length in seconds}';

    #[\Override]
    protected $description = 'Stop every refresh of one account from calling the upstream for a number of seconds';

    public function handle(CooldownAccountAction $action): int
    {
        $positive = ['options' => ['min_range' => 1]];
        $account_id = filter_var($this->argument('account_id'), FILTER_VALIDATE_INT, $positive);
        $seconds = filter_var($this->argument('seconds'), FILTER_VALIDATE_INT, $positive);

        if (! is_int($account_id) || ! is_int($seconds)) {
            $this->error('account_id and seconds must be positive whole numbers.');

            return self::FAILURE;
        }

        $action->execute(ActorData::system(), new CooldownAccountData($account_id, $seconds));
        $this->info("Account {$account_id} cooled for {$seconds} seconds.");

        return self::SUCCESS;
    }
}
