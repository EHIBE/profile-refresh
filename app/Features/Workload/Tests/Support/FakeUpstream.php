<?php

declare(strict_types=1);

namespace App\Features\Workload\Tests\Support;

use App\Features\Workload\Actions\RenderFakeProfileAction;
use App\Features\Workload\DTOs\RenderFakeProfileData;
use App\Shared\Authorization\ActorData;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

final class FakeUpstream
{
    public static function serve(): void
    {
        Http::fake(function (Request $request): PromiseInterface {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);
            $response = app(RenderFakeProfileAction::class)->execute(ActorData::guest(), new RenderFakeProfileData(basename($path)));

            return Http::response($response->body, $response->status, $response->headers);
        });
    }
}
