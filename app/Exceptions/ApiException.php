<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Lang;
use Throwable;

class ApiException extends \Exception
{
    /**
     * Error code.
     */
    protected string $errorCode;

    /**
     * HTTP status code.
     */
    protected int $statusCode;

    /**
     * Additional details.
     */
    protected mixed $details;

    /**
     * Human-readable translations map.
     */
    protected static array $humanReadableMessages = [
        'validation_failed' => 'Ошибка валидации данных',
        'not_found' => 'Запись не найдена',
        'unauthorized' => 'Не авторизован',
        'forbidden' => 'Доступ запрещён',
        'bad_request' => 'Неверный запрос',
        'server_error' => 'Внутренняя ошибка сервера',
        'method_not_allowed' => 'Метод не поддерживается',
        'resource_conflict' => 'Конфликт ресурсов',
        'rate_limit_exceeded' => 'Превышен лимит запросов',
    ];

    /**
     * Create a new API exception.
     */
    public function __construct(
        string $errorCode,
        ?string $message = null,
        int $statusCode = 400,
        mixed $details = null,
        ?Throwable $previous = null
    ) {
        $this->errorCode = $errorCode;
        $this->statusCode = $statusCode;
        $this->details = $details;

        // Try to get human-readable message
        $humanMessage = self::$humanReadableMessages[$errorCode] ?? null;
        $translatedMessage = Lang::has("api.errors.{$errorCode}") 
            ? __("api.errors.{$errorCode}") 
            : null;

        $finalMessage = $message ?? $translatedMessage ?? $humanMessage ?? $errorCode;

        parent::__construct($finalMessage, 0, $previous);
    }

    /**
     * Get the error code.
     */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * Get the HTTP status code.
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get the details.
     */
    public function getDetails(): mixed
    {
        return $this->details;
    }

    /**
     * Render the exception as an HTTP response.
     */
    public function render(): JsonResponse
    {
        $response = [
            'success' => false,
            'error' => [
                'code' => $this->errorCode,
                'message' => $this->getMessage(),
            ],
        ];

        if ($this->details !== null) {
            $response['error']['details'] = $this->details;
        }

        return response()->json($response, $this->statusCode);
    }

    /**
     * Create a validation exception.
     */
    public static function validation(
        array $errors,
        ?string $message = null
    ): self {
        return new self(
            'VALIDATION_ERROR',
            $message ?? 'Ошибка валидации данных',
            422,
            $errors
        );
    }

    /**
     * Create a not found exception.
     */
    public static function notFound(
        ?string $message = null,
        mixed $details = null
    ): self {
        return new self(
            'NOT_FOUND',
            $message ?? 'Запись не найдена',
            404,
            $details
        );
    }

    /**
     * Create an unauthorized exception.
     */
    public static function unauthorized(
        ?string $message = null
    ): self {
        return new self(
            'UNAUTHORIZED',
            $message ?? 'Не авторизован',
            401
        );
    }

    /**
     * Create a forbidden exception.
     */
    public static function forbidden(
        ?string $message = null,
        mixed $details = null
    ): self {
        return new self(
            'FORBIDDEN',
            $message ?? 'Доступ запрещён',
            403,
            $details
        );
    }

    /**
     * Create a bad request exception.
     */
    public static function badRequest(
        ?string $message = null,
        mixed $details = null
    ): self {
        return new self(
            'BAD_REQUEST',
            $message ?? 'Неверный запрос',
            400,
            $details
        );
    }

    /**
     * Create a conflict exception.
     */
    public static function conflict(
        ?string $message = null,
        mixed $details = null
    ): self {
        return new self(
            'RESOURCE_CONFLICT',
            $message ?? 'Конфликт ресурсов',
            409,
            $details
        );
    }

    /**
     * Create a rate limit exception.
     */
    public static function rateLimit(
        ?string $message = null,
        ?int $retryAfter = null
    ): self {
        $exception = new self(
            'RATE_LIMIT_EXCEEDED',
            $message ?? 'Превышен лимит запросов',
            429
        );

        if ($retryAfter) {
            $exception->retryAfter = $retryAfter;
        }

        return $exception;
    }

    /**
     * Create an internal server error exception.
     */
    public static function serverError(
        ?string $message = null,
        mixed $details = null
    ): self {
        return new self(
            'SERVER_ERROR',
            $message ?? 'Внутренняя ошибка сервера',
            500,
            $details
        );
    }

    /**
     * Create an exception from an array of options.
     */
    public static function fromArray(array $options): self
    {
        return new self(
            $options['code'] ?? 'UNKNOWN_ERROR',
            $options['message'] ?? null,
            $options['status'] ?? 400,
            $options['details'] ?? null
        );
    }
}