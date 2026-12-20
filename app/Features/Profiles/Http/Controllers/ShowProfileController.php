<?php

declare(strict_types=1);

namespace App\Features\Profiles\Http\Controllers;

use App\Features\Profiles\Actions\ShowProfileAction;
use App\Features\Profiles\DTOs\ShowProfileData;
use App\Shared\Authorization\ActorData;
use Inertia\Inertia;
use Inertia\Response;

final class ShowProfileController
{
    public function __invoke(int $profile, ShowProfileAction $action): Response
    {
        $page = $action->execute(ActorData::guest(), new ShowProfileData($profile));

        return Inertia::render('Profiles/Show', [
            'profile' => $page->profile,
            'attempts' => $page->attempts,
        ]);
    }
}
