<?php

namespace App\Http\ApiResponses;

use Illuminate\Http\JsonResponse;

class ErrorResponse extends ApiResponse
{
    /**
     * Build the error response.
     */
    public function build(): JsonResponse
    {
        $structure = [
            'success' => false,
            'error' => [
                'code' => $this->errorCode,
                'message' => $this->message,
            ],
        ];

        if ($this->errorDetails !== null) {
            $structure['error']['details'] = $this->errorDetails;
        }

        return response()->json($structure, $this->statusCode);
    }

    /**
     * Create an unauthenticated response.
     */
    public static function unauthenticated(
        string $message = 'Не аутентифицирован'
    ): JsonResponse {
        $response = new self();
        $response->errorCode = 'UNAUTHENTICATED';
        $response->message = $message;
        $response->statusCode = 401;

        return $response->build();
    }

    /**
     * Create a forbidden response.
     */
    public static function forbidden(
        string $message = 'Доступ запрещён',
        mixed $details = null
    ): JsonResponse {
        $response = new self();
        $response->errorCode = 'FORBIDDEN';
        $response->message = $message;
        $response->errorDetails = $details;
        $response->statusCode = 403;

        return $response->build();
    }

    /**
     * Create a not found response.
     */
    public static function notFound(
        string $message = 'Ресурс не найден',
        mixed $details = null
    ): JsonResponse {
        $response = new self();
        $response->errorCode = 'NOT_FOUND';
        $response->message = $message;
        $response->errorDetails = $details;
        $response->statusCode = 404;

        return $response->build();
    }

    /**
     * Create a validation error response.
     */
    public static function validationError(
        array $errors,
        string $message = 'Ошибка валидации'
    ): JsonResponse {
        $response = new self();
        $response->errorCode = 'VALIDATION_ERROR';
        $response->message = $message;
        $response->errorDetails = $errors;
        $response->statusCode = 422;

        return $response->build();
    }

    /**
     * Create a method not allowed response.
     */
    public static function methodNotAllowed(
        string $message = 'Метод не поддерживается'
    ): JsonResponse {
        $response = new self();
        $response->errorCode = 'METHOD_NOT_ALLOWED';
        $response->message = $message;
        $response->statusCode = 405;

        return $response->build();
    }

    /**
     * Create a too many requests response.
     */
    public static function tooManyRequests(
        string $message = 'Слишком много запросов',
        ?int $retryAfter = null
    ): JsonResponse {
        $response = new self();
        $response->errorCode = 'TOO_MANY_REQUESTS';
        $response->message = $message;
        $response->statusCode = 429;

        $build = $response->build();

        if ($retryAfter) {
            $build->header('Retry-After', $retryAfter);
        }

        return $build;
    }

    /**
     * Create an internal server error response.
     */
    public static function serverError(
        string $message = 'Внутренняя ошибка сервера',
        ?string $details = null
    ): JsonResponse {
        $response = new self();
        $response->errorCode = 'SERVER_ERROR';
        $response->message = $message;
        $response->errorDetails = $details;
        $response->statusCode = 500;

        return $response->build();
    }
}