<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ValidatePagination
{
    /**
     * Default pagination limits.
     */
    protected const DEFAULT_PER_PAGE = 15;
    protected const MAX_PER_PAGE = 100;

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only validate for paginated requests
        if ($this->isPaginationRequest($request)) {
            $this->validatePaginationParams($request);
        }

        $response = $next($request);

        // Add pagination headers to response
        if ($response->headers->get('Content-Type') === 'application/json') {
            $this->addPaginationHeaders($response, $request);
        }

        return $response;
    }

    /**
     * Check if this is a pagination request.
     */
    protected function isPaginationRequest(Request $request): bool
    {
        return $request->has('page') ||
               $request->has('per_page') ||
               $request->boolean('paginate', true);
    }

    /**
     * Validate pagination parameters.
     */
    protected function validatePaginationParams(Request $request): void
    {
        $rules = [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:' . self::MAX_PER_PAGE],
            'sort' => ['sometimes', 'string', 'max:100'],
            'direction' => ['sometimes', 'string', 'in:asc,desc,ASC,DESC'],
        ];

        $messages = [
            'page.integer' => 'Номер страницы должен быть целым числом',
            'page.min' => 'Номер страницы должен быть не менее :min',
            'per_page.integer' => 'Количество элементов на странице должно быть целым числом',
            'per_page.min' => 'Количество элементов на странице должно быть не менее :min',
            'per_page.max' => 'Количество элементов на странице не может превышать :max',
            'direction.in' => 'Направление сортировки должно быть asc или desc',
        ];

        validator($request->all(), $rules, $messages)->validate();

        // Set default values if not provided
        if (!$request->has('per_page')) {
            $request->merge(['per_page' => self::DEFAULT_PER_PAGE]);
        }

        if (!$request->has('direction')) {
            $request->merge(['direction' => 'asc']);
        }
    }

    /**
     * Add pagination headers to response.
     */
    protected function addPaginationHeaders(Response $response, Request $request): void
    {
        $response->headers->set('X-Pagination-Per-Page', (string) $request->input('per_page', self::DEFAULT_PER_PAGE));
        $response->headers->set('X-Pagination-Current-Page', (string) $request->input('page', 1));

        // Add rate limit headers
        $remaining = $response->headers->get('X-RateLimit-Remaining');
        if ($remaining !== null) {
            $response->headers->set('X-RateLimit-Remaining', $remaining);
        }
    }
}