<?php

declare(strict_types=1);

namespace App\Features\Workload\Jobs;

use App\Features\Workload\Actions\SampleWorkloadAction;
use App\Features\Workload\DTOs\SampleWorkloadData;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SampleWorkloadJob implements ShouldQueue
{
    use Queueable;

    private const int SAMPLE_DELAY_SECONDS = 1;

    public int $tries = 1;

    public function __construct(public readonly int $run_id)
    {
        $this->onQueue('alerts');
    }

    public function handle(SampleWorkloadAction $sample, Dispatcher $bus): void
    {
        if (! $sample->execute(ActorData::system(), new SampleWorkloadData($this->run_id))->finished) {
            $bus->dispatch(new self($this->run_id)->delay(self::SAMPLE_DELAY_SECONDS));
        }
    }
}
