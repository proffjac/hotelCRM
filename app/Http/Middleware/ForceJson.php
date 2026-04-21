<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceJson
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Force Accept header to application/json for API routes
        if ($request->is('api/*')) {
            $request->headers->set('Accept', 'application/json');
        }

        // Handle graceful mode - return data without wrapping
        $graceful = $request->attributes->get('graceful', false);

        $response = $next($request);

        // In graceful mode, unwrap data from standard response structure
        if ($graceful && $response->headers->get('Content-Type') === 'application/json') {
            $content = json_decode($response->getContent(), true);

            if (is_array($content) && isset($content['data'])) {
                // Return just the data in graceful mode
                $response->setContent(json_encode($content['data']));
            }
        }

        return $response;
    }
}