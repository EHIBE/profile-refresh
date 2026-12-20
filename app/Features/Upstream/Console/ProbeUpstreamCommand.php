<?php

declare(strict_types=1);

namespace App\Features\Upstream\Console;

use App\Features\Upstream\Actions\ProbeUpstreamAction;
use App\Features\Upstream\DTOs\ProbeUpstreamData;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ProblemException;
use Illuminate\Console\Command;

final class ProbeUpstreamCommand extends Command
{
    #[\Override]
    protected $signature = 'upstream:probe {username}';

    #[\Override]
    protected $description = 'Fetch one profile once and print its classification, never its body';

    public function handle(ProbeUpstreamAction $action): int
    {
        try {
            $result = $action->execute(ActorData::system(), new ProbeUpstreamData($this->argument('username')));
        } catch (ProblemException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line(sprintf(
            'status %s, outcome %s, failure %s, bytes %d, sha256 %s, duration_ms %d',
            $result->status ?? 'none',
            $result->outcome->value,
            $result->failure_code ?? 'none',
            $result->body_bytes,
            $result->payload_sha256,
            $result->duration_ms,
        ));

        return self::SUCCESS;
    }
}
