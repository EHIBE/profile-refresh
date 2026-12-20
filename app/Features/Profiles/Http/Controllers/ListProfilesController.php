<?php

declare(strict_types=1);

namespace App\Features\Profiles\Http\Controllers;

use App\Features\Profiles\Actions\ListProfilesAction;
use App\Features\Profiles\Http\Requests\ListProfilesRequest;
use App\Shared\Authorization\ActorData;
use Inertia\Inertia;
use Inertia\Response;

final class ListProfilesController
{
    public function __invoke(ListProfilesRequest $request, ListProfilesAction $action): Response
    {
        $page = $action->execute(ActorData::guest(), $request->toData());

        return Inertia::render('Profiles/Index', [
            'filters' => ['q' => $page->q],
            'profiles' => [
                'data' => $page->items,
                'next_page_url' => $page->next_page_url,
                'prev_page_url' => $page->prev_page_url,
            ],
        ]);
    }
}
