<?php

namespace Isapp\SeoMcp\Http\Controllers;

use Illuminate\Http\Response;
use Isapp\SeoMcp\IndexNow\IndexNowKey;

/**
 * GET /{key}.txt: the IndexNow key file at the site root. The search engines of IndexNow read it to check a
 * submission of the hub. Only the key of the current token answers; another key of 64 hex characters gets 404.
 */
class IndexNowKeyController
{
    /**
     * @param  string  $indexNowKey  The key in the path (the route parameter).
     */
    public function __invoke(IndexNowKey $keys, string $indexNowKey): Response
    {
        $key = $keys->for((string) config('seo-mcp.token'));

        abort_unless(hash_equals($key, $indexNowKey), 404);

        return new Response($key, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            // A new token gives a new key: a proxy must not keep the old file.
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
