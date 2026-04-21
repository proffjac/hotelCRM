<?php

namespace App\Http\ApiResponses;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class SuccessResponse extends ApiResponse
{
    /**
     * Build the success response.
     */
    public function build(): JsonResponse
    {
        $structure = $this->buildStructure();

        // Handle pagination if data is a paginator
        if ($this->data instanceof LengthAwarePaginator) {
            $this->addPaginationMeta($this->data);
            $structure['data'] = $this->data->items();
            $structure['meta'] = $this->meta;
            $structure['links'] = $this->links;
        }

        return response()->json($structure, $this->statusCode);
    }

    /**
     * Create a paginated response.
     */
    public static function paginate(
        LengthAwarePaginator $paginator,
        string $message = ''
    ): JsonResponse {
        $response = new self();
        $response->data = $paginator->items();
        $response->message = $message;
        $response->statusCode = 200;
        $response->addPaginationMeta($paginator);

        return $response->build();
    }

    /**
     * Create a created response.
     */
    public static function created(
        mixed $data = null,
        string $message = 'Ресурс успешно создан'
    ): JsonResponse {
        $response = new self();
        $response->data = $data;
        $response->message = $message;
        $response->statusCode = 201;

        return $response->build();
    }

    /**
     * Create an accepted response.
     */
    public static function accepted(
        mixed $data = null,
        string $message = 'Запрос принят'
    ): JsonResponse {
        $response = new self();
        $response->data = $data;
        $response->message = $message;
        $response->statusCode = 202;

        return $response->build();
    }

    /**
     * Create a no content response.
     */
    public static function noContent(string $message = ''): JsonResponse
    {
        $response = new self();
        $response->data = null;
        $response->message = $message;
        $response->statusCode = 204;

        return response()->json(null, 204);
    }
}