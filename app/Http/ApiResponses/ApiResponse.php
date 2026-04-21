<?php

namespace App\Http\ApiResponses;

use Illuminate\Http\JsonResponse;

abstract class ApiResponse
{
    /**
     * Default HTTP status code.
     */
    protected int $statusCode = 200;

    /**
     * Response data.
     */
    protected mixed $data = null;

    /**
     * Response message.
     */
    protected string $message = '';

    /**
     * Response meta information.
     */
    protected ?array $meta = null;

    /**
     * Response links for pagination.
     */
    protected ?array $links = null;

    /**
     * Error code.
     */
    protected ?string $errorCode = null;

    /**
     * Error details.
     */
    protected mixed $errorDetails = null;

    /**
     * Build the response.
     */
    abstract public function build(): JsonResponse;

    /**
     * Create a success response.
     */
    public static function send(
        mixed $data = null,
        string $message = '',
        int $statusCode = 200
    ): JsonResponse {
        $response = new SuccessResponse();
        $response->data = $data;
        $response->message = $message;
        $response->statusCode = $statusCode;

        return $response->build();
    }

    /**
     * Create an error response.
     */
    public static function error(
        string $code,
        string $message,
        mixed $details = null,
        int $statusCode = 400
    ): JsonResponse {
        $response = new ErrorResponse();
        $response->errorCode = $code;
        $response->message = $message;
        $response->errorDetails = $details;
        $response->statusCode = $statusCode;

        return $response->build();
    }

    /**
     * Set meta information.
     */
    public function withMeta(array $meta): self
    {
        $this->meta = $meta;
        return $this;
    }

    /**
     * Set pagination links.
     */
    public function withLinks(array $links): self
    {
        $this->links = $links;
        return $this;
    }

    /**
     * Build the standard response structure.
     */
    protected function buildStructure(): array
    {
        $response = [
            'success' => true,
            'message' => $this->message,
        ];

        if ($this->data !== null) {
            $response['data'] = $this->data;
        }

        if ($this->meta !== null) {
            $response['meta'] = $this->meta;
        }

        if ($this->links !== null) {
            $response['links'] = $this->links;
        }

        return $response;
    }

    /**
     * Add pagination meta to the response.
     */
    protected function addPaginationMeta($paginator): void
    {
        $this->meta = [
            'current_page' => $paginator->currentPage(),
            'from' => $paginator->firstItem(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
        ];

        $this->links = [
            'first' => $paginator->url(1),
            'last' => $paginator->url($paginator->lastPage()),
            'prev' => $paginator->previousPageUrl(),
            'next' => $paginator->nextPageUrl(),
        ];
    }
}