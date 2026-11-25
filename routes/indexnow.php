<?php

use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Isapp\SeoMcp\Http\Controllers\IndexNowKeyController;

/*
|--------------------------------------------------------------------------
| The IndexNow key file
|--------------------------------------------------------------------------
|
| The SEO MCP Hub sends the changed URLs of the site to IndexNow. The search engines then read the key file at the
| site root. The route takes any 64 hex characters as the key, and the controller answers only the key of the current
| token: so a token change works also with a cached route file. The route has no token check: the search engines
| read it. The rate limit of the contract API applies. The service provider loads this file only when
| "seo-mcp.token" is set.
|
*/

Route::get('{indexNowKey}.txt', IndexNowKeyController::class)
    ->where('indexNowKey', '[a-f0-9]{64}')
    ->middleware(ThrottleRequests::class.':'.max(1, (int) config('seo-mcp.rate_limit')).',1')
    ->name('seo-mcp.indexnow-key');
