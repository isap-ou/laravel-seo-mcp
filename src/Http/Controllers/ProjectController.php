<?php

namespace Isapp\SeoMcp\Http\Controllers;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Isapp\SeoMcp\AiVisibility\ConfigAiVisibility;
use Isapp\SeoMcp\Market\ConfigMarkets;
use Isapp\SeoMcp\Market\Data\Market;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Support\SiteUrl;

/**
 * GET /seo-mcp/project: the project data that the hub reads at each call and does not store, {sitemap_url, markets,
 * ai_visibility}.
 *
 * "sitemap_url" comes from SitemapProvider::url(), or is null when no SitemapProvider is bound. "markets" comes from
 * "seo-mcp.markets": a list of Market objects with the key "language". "ai_visibility" comes from
 * "seo-mcp.ai_visibility": the brand, the competitors and the prompts.
 */
class ProjectController
{
    public function __invoke(Container $container, ConfigMarkets $configMarkets, ConfigAiVisibility $configAiVisibility): JsonResponse
    {
        $sitemapUrl = $container->bound(SitemapProvider::class) ? $container->make(SitemapProvider::class)->url() : null;

        if ($sitemapUrl !== null && ! SiteUrl::isAbsoluteHttp($sitemapUrl)) {
            return new JsonResponse(['message' => "SitemapProvider::url() returned an invalid URL: {$sitemapUrl}. Return an absolute http(s) URL or null."], 500);
        }

        try {
            $markets = $configMarkets->markets();
        } catch (ValidationException $e) {
            return new JsonResponse(['message' => 'seo-mcp.markets is invalid: '.implode(' ', Arr::flatten($e->errors()))], 500);
        }

        try {
            $aiVisibility = $configAiVisibility->profile();
        } catch (ValidationException $e) {
            return new JsonResponse(['message' => 'seo-mcp.ai_visibility is invalid: '.implode(' ', Arr::flatten($e->errors()))], 500);
        }

        return new JsonResponse([
            'sitemap_url' => $sitemapUrl,
            'markets' => array_map(fn (Market $market): array => $market->toArray(), $markets),
            'ai_visibility' => $aiVisibility->toArray(),
        ], options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
