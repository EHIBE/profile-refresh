<?php

declare(strict_types=1);

namespace App\Features\Profiles\Console;

use App\Features\Profiles\Actions\ClaimDueProfilesAction;
use App\Features\Profiles\DTOs\ClaimProfilesData;
use App\Features\Profiles\Enums\RefreshHandlerEnum;
use App\Shared\Authorization\ActorData;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class DispatchDueProfilesCommand extends Command
{
    #[\Override]
    protected $signature = 'profiles:dispatch-due';

    #[\Override]
    protected $description = 'Claim every due profile once and queue its refresh job';

    public function handle(ClaimDueProfilesAction $action): int
    {
        $handler = RefreshHandlerEnum::tryFrom($this->laravel->make('config')->string('refresh.handler')) ?? RefreshHandlerEnum::Fixed;
        $result = $action->execute(ActorData::system(), new ClaimProfilesData(null, $handler, null, (string) Str::uuid()));

        $this->line("claimed {$result->claimed}, skipped {$result->skipped}, reclaimed {$result->reclaimed}");

        return self::SUCCESS;
    }
}
