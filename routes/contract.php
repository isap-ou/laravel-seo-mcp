<?php

use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Isapp\SeoMcp\Http\Controllers\EntrySourceController;
use Isapp\SeoMcp\Http\Controllers\LinkStatusController;
use Isapp\SeoMcp\Http\Controllers\LocalesController;
use Isapp\SeoMcp\Http\Controllers\PageController;
use Isapp\SeoMcp\Http\Controllers\ProjectController;
use Isapp\SeoMcp\Http\Controllers\PromptController;
use Isapp\SeoMcp\Http\Controllers\RenderController;
use Isapp\SeoMcp\Http\Controllers\SitemapController;
use Isapp\SeoMcp\Http\Middleware\AddProtocolHeaders;
use Isapp\SeoMcp\Http\Middleware\VerifyHubToken;

/*
|--------------------------------------------------------------------------
| The contract API for the SEO MCP Hub
|--------------------------------------------------------------------------
|
| The routes are read-only and stateless: they are not in the "web" group, so they have no session and no CSRF
| check. AddProtocolHeaders comes first, so that a 401 or a 429 answer has the protocol header too. The rate limit
| ("seo-mcp.rate_limit" requests per minute and client IP) comes before the token check: it also limits the guesses
| of a token. The service provider loads this file only when "seo-mcp.token" is set.
|
*/

Route::prefix('seo-mcp')
    ->name('seo-mcp.')
    ->middleware([
        AddProtocolHeaders::class,
        ThrottleRequests::class.':'.max(1, (int) config('seo-mcp.rate_limit')).',1',
        VerifyHubToken::class,
    ])
    ->group(function (): void {
        Route::get('locales', LocalesController::class)->name('locales');
        Route::post('render', RenderController::class)->name('render');
        Route::post('render-batch', [RenderController::class, 'batch'])->name('render-batch');
        Route::post('link-status', LinkStatusController::class)->name('link-status');
        Route::get('sitemap', SitemapController::class)->name('sitemap');
        Route::get('pages', [PageController::class, 'index'])->name('pages.index');
        Route::get('page', [PageController::class, 'show'])->name('pages.show');
        Route::get('entry-source', EntrySourceController::class)->name('entry-source');
        Route::get('project', ProjectController::class)->name('project');
        Route::get('prompts', [PromptController::class, 'index'])->name('prompts.index');
        Route::get('prompts/{name}', [PromptController::class, 'show'])->name('prompts.show');
    });
