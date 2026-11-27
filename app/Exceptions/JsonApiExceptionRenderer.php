<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders exceptions on API routes as JSON:API error documents.
 *
 * @see https://jsonapi.org/format/#errors
 */
final class JsonApiExceptionRenderer
{
    public const string CONTENT_TYPE = 'application/vnd.api+json';

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') || $e instanceof HttpResponseException) {
            return null;
        }

        [$status, $errors, $headers] = match (true) {
            $e instanceof ValidationException => [$e->status, $this->validationErrors($e), []],
            $e instanceof AuthenticationException => [Response::HTTP_UNAUTHORIZED, [$this->error(Response::HTTP_UNAUTHORIZED, $e->getMessage())], []],
            $e instanceof HttpExceptionInterface => [$e->getStatusCode(), [$this->error($e->getStatusCode(), $e->getMessage())], $e->getHeaders()],
            default => [Response::HTTP_INTERNAL_SERVER_ERROR, [$this->serverError($e)], []],
        };

        return new JsonResponse(['errors' => $errors], $status, [...$headers, 'Content-Type' => self::CONTENT_TYPE]);
    }

    /**
     * @return array<string, mixed>
     */
    private function error(int $status, string $detail = ''): array
    {
        $title = Response::$statusTexts[$status] ?? 'Error';

        return [
            'status' => (string) $status,
            'title' => $title,
            'detail' => $detail !== '' ? $detail : $title,
        ];
    }

    /**
     * One error object per failed field, pointing at the attribute in the request document.
     *
     * @return list<array<string, mixed>>
     */
    private function validationErrors(ValidationException $e): array
    {
        $errors = [];

        foreach ($e->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $errors[] = [
                    ...$this->error($e->status, $message),
                    'source' => ['pointer' => '/data/attributes/'.str_replace('.', '/', $field)],
                ];
            }
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    private function serverError(Throwable $e): array
    {
        if (! config('app.debug')) {
            return $this->error(Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return [
            ...$this->error(Response::HTTP_INTERNAL_SERVER_ERROR, $e->getMessage()),
            'meta' => [
                'exception' => $e::class,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ],
        ];
    }
}
