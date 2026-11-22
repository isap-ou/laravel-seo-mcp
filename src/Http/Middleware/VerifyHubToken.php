<?php

namespace Isapp\SeoMcp\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only when its "X-SeoMcp-Token" header is the token of "seo-mcp.token".
 *
 * The token is in its own header, not in "Authorization". A staging site behind web server basic auth uses
 * "Authorization" for that basic auth.
 */
class VerifyHubToken
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('seo-mcp.token');
        $given = $request->header('X-SeoMcp-Token');

        if ($expected === '' || ! \is_string($given) || ! hash_equals($expected, $given)) {
            return new JsonResponse(['message' => 'The SEO MCP token is missing or wrong.'], 401);
        }

        return $next($request);
    }
}
