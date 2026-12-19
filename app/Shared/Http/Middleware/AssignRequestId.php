<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class AssignRequestId
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request_id = (string) Str::uuid();

        $request->attributes->set('request_id', $request_id);
        Context::add('request_id', $request_id);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $request_id);

        return $response;
    }
}
