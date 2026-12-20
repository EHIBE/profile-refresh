<?php

declare(strict_types=1);

namespace App\Features\Workload\Http\Controllers;

use App\Features\Workload\Actions\StartWorkloadAction;
use App\Features\Workload\Exceptions\WorkloadDisabledException;
use App\Features\Workload\Http\Requests\StartWorkloadRequest;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

final class StartWorkloadController
{
    public function __invoke(StartWorkloadRequest $request, StartWorkloadAction $action): RedirectResponse
    {
        try {
            $action->execute(ActorData::guest(), $request->toData());
        } catch (ForbiddenException|WorkloadDisabledException $exception) {
            Log::channel('refresh')->warning('workload.trigger_denied', ['route' => $request->route()?->getName(), 'ip' => $request->ip()]);

            throw $exception;
        }

        return to_route('workload.run.show');
    }
}
