<?php

declare(strict_types=1);

namespace App\Features\Workload\Http\Controllers;

use App\Features\Workload\Actions\ShowWorkloadAction;
use App\Shared\Authorization\ActorData;
use Inertia\Inertia;
use Inertia\Response;

final class ShowWorkloadController
{
    public function __invoke(ShowWorkloadAction $action): Response
    {
        $page = $action->execute(ActorData::guest());

        return Inertia::render('Workload/Show', [
            'runs' => $page->runs,
            'active' => $page->active,
            'can_run' => $page->can_run,
            'defaults' => $page->defaults,
        ]);
    }
}
