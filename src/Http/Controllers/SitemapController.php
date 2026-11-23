<?php

namespace Isapp\SeoMcp\Http\Controllers;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Isapp\SeoMcp\Http\Concerns\PagesResults;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Sitemap\SitemapProvider;

/**
 * GET /seo-mcp/sitemap?locale=&offset=&limit=: the URLs that crawlers get, including listing and pagination URLs.
 *
 * The answer is {total, offset, limit, entries}. Each entry is a SitemapEntry. The limit is 1 to 1000 (default 200).
 * With a locale, only the entries with a ref in that locale count: an entry without a ref (a pagination URL) is left
 * out. The total counts after the filter.
 */
class SitemapController
{
    use PagesResults;

    public function __invoke(Request $request, Container $container, LocaleProvider $locales): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['nullable', 'string', Rule::in($locales->locales())],
            ...$this->pagingRules(),
        ], ['locale.in' => 'The locale must be one of the site locales: '.implode(', ', $locales->locales()).'.']);

        if (! $container->bound(SitemapProvider::class)) {
            return new JsonResponse(['message' => 'SitemapProvider is not bound. Bind an implementation in your service provider.'], 501);
        }

        $locale = $validated['locale'] ?? null;
        $all = $container->make(SitemapProvider::class)->entries();
        $window = $this->window(
            $locale === null ? $all : $this->inLocale($all, $locale),
            isset($validated['offset']) ? (int) $validated['offset'] : null,
            isset($validated['limit']) ? (int) $validated['limit'] : null,
        );
        $entries = [];
        $invalidUrl = '';

        try {
            foreach ($window['items'] as $entry) {
                /** @var SitemapEntry $entry */
                $item = $entry->toArray();
                $invalidUrl = $entry->url;
                SitemapEntry::validate($item);
                $entries[] = $item;
            }
        } catch (ValidationException $e) {
            return new JsonResponse(['message' => "SitemapProvider returned an invalid entry ({$invalidUrl}): ".implode(' ', Arr::flatten($e->errors()))], 500);
        }

        return new JsonResponse([
            'total' => $window['total'],
            'offset' => $window['offset'],
            'limit' => $window['limit'],
            'entries' => $entries,
        ], options: JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * The entries with a ref in the locale.
     *
     * @param  iterable<SitemapEntry>  $entries
     * @return \Generator<int, SitemapEntry>
     */
    private function inLocale(iterable $entries, string $locale): \Generator
    {
        foreach ($entries as $entry) {
            if ($entry->ref?->locale === $locale) {
                yield $entry;
            }
        }
    }
}
