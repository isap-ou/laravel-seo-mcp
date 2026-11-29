<?php

namespace Isapp\SeoMcp\Http\Middleware;

use Closure;
use Composer\InstalledVersions;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes each contract API request a JSON request and adds the protocol headers to each response.
 *
 * The hub reads "X-SeoMcp-Protocol" and refuses another major version. "X-SeoMcp-Client-Version" is the
 * installed version of this package: only an answer to a request with the right token has it. "Cache-Control:
 * no-store" keeps a proxy, for example Cloudflare, from keeping a contract response.
 */
class AddProtocolHeaders
{
    /**
     * The version of the contract API. A breaking change of the API needs a new major version. A new route needs a new
     * minor version: 1.1 added render-batch, link-status, sitemap, pages, page, entry-source and project. 1.2 added the
     * IndexNow key file at the site root (routes/indexnow.php). 1.3 added "profiles" and "description" to the brand of
     * project.
     */
    public const PROTOCOL = '1.3';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Laravel answers a JSON request with a JSON validation error, not with a redirect.
        $request->headers->set('Accept', 'application/json');

        $response = $next($request);

        $response->headers->set('X-SeoMcp-Protocol', self::PROTOCOL);
        $response->headers->set('Cache-Control', 'no-store, private');

        // Only a caller with the token learns the exact package version. A 401 or a 429 answer does not show it.
        if (! in_array($response->getStatusCode(), [401, 429], true)) {
            $response->headers->set('X-SeoMcp-Client-Version', $this->clientVersion());
        }

        return $response;
    }

    private function clientVersion(): string
    {
        if (! InstalledVersions::isInstalled('isapp/laravel-seo-mcp')) {
            return 'unknown';
        }

        return InstalledVersions::getPrettyVersion('isapp/laravel-seo-mcp') ?? 'unknown';
    }
}
