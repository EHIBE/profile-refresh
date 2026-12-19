<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final readonly class ProblemJsonRenderer
{
    private const string CONTENT_TYPE = 'application/problem+json';

    public function __construct(private Repository $config) {}

    public function render(Throwable $exception, Request $request): JsonResponse
    {
        [$type, $detail, $extensions] = $this->describe($exception);
        $status = $this->statusFor($exception, $type);

        $body = [
            'type' => rtrim($this->config->string('app.url'), '/').'/problems/'.$type->value,
            'title' => $type->title(),
            'status' => $status,
            'detail' => $detail,
            ...$extensions,
            'request_id' => $this->requestId($request),
        ];

        return new JsonResponse($body, $status, [...$this->headersFor($exception), 'Content-Type' => self::CONTENT_TYPE])
            ->setEncodingOptions(JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array{ProblemType, string, array<string, mixed>}
     */
    private function describe(Throwable $exception): array
    {
        return match (true) {
            $exception instanceof ProblemException => [$exception->problemType(), $exception->getMessage(), $exception->problemExtensions()],
            $exception instanceof AuthenticationException => [ProblemType::Unauthenticated, 'Authentication is required.', []],
            $exception instanceof AuthorizationException => $exception->status() === 404
                ? [ProblemType::NotFound, 'The requested record was not found.', []]
                : [ProblemType::Forbidden, 'This action is not allowed.', []],
            $exception instanceof ModelNotFoundException => [ProblemType::NotFound, 'The requested record was not found.', []],
            $exception instanceof ValidationException => [ProblemType::ValidationFailed, 'The given data was invalid.', ['errors' => $exception->errors()]],
            $exception instanceof ThrottleRequestsException => [ProblemType::RateLimited, 'Too many attempts. Try again later.', []],
            $exception instanceof PostTooLargeException => [ProblemType::PayloadTooLarge, 'The request body is too large.', []],
            $exception instanceof HttpExceptionInterface => $this->describeHttp($exception->getStatusCode()),
            default => [ProblemType::ServerError, 'An unexpected error occurred.', []],
        };
    }

    /**
     * @return array{ProblemType, string, array<string, mixed>}
     */
    private function describeHttp(int $status): array
    {
        return match (true) {
            $status === 401 => [ProblemType::Unauthenticated, 'Authentication is required.', []],
            $status === 403 => [ProblemType::Forbidden, 'This action is not allowed.', []],
            $status === 404 => [ProblemType::NotFound, 'The requested record was not found.', []],
            $status === 413 => [ProblemType::PayloadTooLarge, 'The request body is too large.', []],
            $status === 429 => [ProblemType::RateLimited, 'Too many attempts. Try again later.', []],
            $status >= 500 => [ProblemType::ServerError, 'An unexpected error occurred.', []],
            default => [ProblemType::RequestRejected, 'The request could not be processed.', []],
        };
    }

    private function statusFor(Throwable $exception, ProblemType $type): int
    {
        if ($exception instanceof HttpExceptionInterface && ! $exception instanceof ProblemException) {
            return $exception->getStatusCode();
        }

        return $type->status();
    }

    /**
     * @return array<string, string>
     */
    private function headersFor(Throwable $exception): array
    {
        if (! $exception instanceof HttpExceptionInterface) {
            return [];
        }

        $retry_after = $exception->getHeaders()['Retry-After'] ?? null;

        return is_scalar($retry_after) ? ['Retry-After' => (string) $retry_after] : [];
    }

    private function requestId(Request $request): ?string
    {
        $request_id = $request->attributes->get('request_id');

        return is_string($request_id) ? $request_id : null;
    }
}
