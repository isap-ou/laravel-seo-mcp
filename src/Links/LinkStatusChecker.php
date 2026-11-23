<?php

namespace Isapp\SeoMcp\Links;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Isapp\SeoMcp\Links\Data\LinkStatus;
use Isapp\SeoMcp\Support\SiteUrl;
use Throwable;

/**
 * Finds the HTTP status of URLs of this site without a network request: the HTTP kernel of this app handles a GET
 * request of each URL, as for a visitor without cookies. The hub uses it to check the internal links of a page
 * (site-audit). The hub does not send requests to the site itself.
 *
 * The check changes nothing on purpose:
 * - Only URLs of "app.url" (SiteUrl::normalize). Another URL gets a message and no request.
 * - The session driver is "array" during the check, so the internal requests write no session.
 * - The internal request comes from 192.0.2.1 (TEST-NET-1, RFC 5737), not from 127.0.0.1: a middleware that trusts
 *   the loopback address (an IP allow list, a debug tool) does not trust the check.
 * - After the last URL, also after an error, the request of the contract API call is the current request again. The
 *   session driver gets its old value at the same time.
 * A GET route that changes data in the project would also change it for a crawler: such a route is a bug of the
 * project.
 */
class LinkStatusChecker
{
    public function __construct(private Application $app) {}

    /**
     * @param  list<string>  $urls
     * @return list<LinkStatus> In the order of the URLs.
     */
    public function check(array $urls): array
    {
        $kernel = $this->app->make(Kernel::class);
        $request = $this->app->make('request');
        $sessionDriver = config('session.driver');
        config(['session.driver' => 'array']);

        try {
            return array_map(fn (string $url): LinkStatus => $this->status($kernel, $url), $urls);
        } finally {
            config(['session.driver' => $sessionDriver]);
            // The "request" rebinding also gives the URL generator the request of the contract API call again.
            $this->app->instance('request', $request);
        }
    }

    private function status(Kernel $kernel, string $url): LinkStatus
    {
        $normalized = SiteUrl::normalize($url);

        if ($normalized === null) {
            return new LinkStatus($url, message: "URL is not on this site: {$url}");
        }

        try {
            $response = $kernel->handle(Request::create($normalized, 'GET', server: [
                'HTTP_USER_AGENT' => 'laravel-seo-mcp link-status',
                'REMOTE_ADDR' => '192.0.2.1',
            ]));
        } catch (Throwable $e) {
            // The kernel renders most exceptions as a response. This is an error of the kernel itself.
            report($e);

            return new LinkStatus($normalized, message: 'The app failed to handle the URL ('.class_basename($e).'). See the log of the site.');
        }

        $location = $response->headers->get('Location');

        return new LinkStatus($normalized, $response->getStatusCode(), $location === null || $location === '' ? null : $location);
    }
}
