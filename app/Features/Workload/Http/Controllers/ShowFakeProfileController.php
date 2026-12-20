<?php

declare(strict_types=1);

namespace App\Features\Workload\Http\Controllers;

use App\Features\Workload\Actions\RenderFakeProfileAction;
use App\Features\Workload\DTOs\RenderFakeProfileData;
use App\Shared\Authorization\ActorData;
use Illuminate\Http\Response;

final class ShowFakeProfileController
{
    public function __invoke(string $username, RenderFakeProfileAction $action): Response
    {
        $result = $action->execute(ActorData::guest(), new RenderFakeProfileData($username));

        return new Response($result->body, $result->status, $result->headers);
    }
}
