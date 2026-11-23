<?php

namespace Isapp\SeoMcp\Statamic\Sitemap;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Support\SiteUrl;
use Pecotamic\Sitemap\Sitemap;
use Pecotamic\Sitemap\SitemapEntry as PecotamicEntry;

/**
 * Reads the sitemap of the pecotamic/sitemap addon.
 *
 * The adapter gives the URLs that the addon puts in the public sitemap.xml of each site.
 * The addon gives no alternates, so the adapter gives none.
 * The addon serves one sitemap file at the root of the app, at the path "pecotamic.sitemap.url".
 */
class PecotamicSitemapProvider implements SitemapProvider
{
    public function __construct(private SitemapUrlMapper $mapper) {}

    /**
     * The URL of the sitemap route of the addon: the origin of "app.url" with "pecotamic.sitemap.url". The URL does not
     * come from the request: behind a proxy the request can have another scheme or host.
     */
    public function url(): ?string
    {
        $path = config('pecotamic.sitemap.url');
        $origin = SiteUrl::origin();

        return \is_string($path) && $path !== '' && $origin !== null ? $origin.'/'.ltrim($path, '/') : null;
    }

    /**
     * Get the sitemap entries as a generator. A URL that occurs a second time is left out.
     *
     * @return \Generator<int, SitemapEntry>
     */
    public function entries(): iterable
    {
        /** @var list<PecotamicEntry> $builderEntries */
        $builderEntries = $this->mapper->forEachSite(fn () => Sitemap::entries());
        $seen = [];

        foreach ($builderEntries as $entry) {
            if (isset($seen[$entry->loc])) {
                continue;
            }

            $seen[$entry->loc] = true;

            yield new SitemapEntry(
                url: $entry->loc,
                lastModified: $entry->lastmod === null ? null : CarbonImmutable::instance($entry->lastmod),
                changeFrequency: $entry->changefreq,
                priority: $entry->priority,
                ref: $this->mapper->ref($entry->loc),
            );
        }
    }
}
