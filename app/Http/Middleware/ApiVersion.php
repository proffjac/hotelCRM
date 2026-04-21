<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiVersion
{
    /**
     * Current API version.
     */
    public const CURRENT_VERSION = 'v1';

    /**
     * Supported API versions.
     */
    public const SUPPORTED_VERSIONS = ['v1'];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get version from header, URL parameter, or default
        $version = $this->getVersion($request);

        // Store version in request for later use
        $request->attributes->set('api_version', $version);
        $request->attributes->set('graceful', $this->isGracefulMode($request));

        $response = $next($request);

        // Add API version headers to response
        $response->headers->set('X-API-Version', $version);
        $response->headers->set('X-API-Graceful', $request->attributes->get('graceful') ? 'true' : 'false');

        return $response;
    }

    /**
     * Get API version from request.
     */
    protected function getVersion(Request $request): string
    {
        // Check URL path (e.g., /api/v1/...)
        if (preg_match('/\/api\/([^\/]+)\//', $request->path(), $matches)) {
            $version = $matches[1];
            if (in_array($version, self::SUPPORTED_VERSIONS)) {
                return $version;
            }
        }

        // Check Accept header
        $acceptHeader = $request->header('Accept');
        if ($acceptHeader && preg_match('/application\/vnd\.api\.([^\s+]+)/', $acceptHeader, $matches)) {
            $version = $matches[1];
            if (in_array($version, self::SUPPORTED_VERSIONS)) {
                return $version;
            }
        }

        // Check X-API-Version header
        $versionHeader = $request->header('X-API-Version');
        if ($versionHeader && in_array($versionHeader, self::SUPPORTED_VERSIONS)) {
            return $versionHeader;
        }

        // Default to current version
        return self::CURRENT_VERSION;
    }

    /**
     * Check if graceful mode is enabled.
     */
    protected function isGracefulMode(Request $request): bool
    {
        // Check query parameter
        if ($request->boolean('graceful')) {
            return true;
        }

        // Check header
        if ($request->header('X-API-Graceful') === 'true') {
            return true;
        }

        return false;
    }
}