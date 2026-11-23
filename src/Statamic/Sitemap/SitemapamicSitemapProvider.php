<?php

namespace Isapp\SeoMcp\Statamic\Sitemap;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Page\Data\Alternate;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use MityDigital\Sitemapamic\Facades\Sitemapamic;
use MityDigital\Sitemapamic\Models\SitemapamicUrl;
use Statamic\Facades\Site;

/**
 * Reads the sitemap of the mitydigital/sitemapamic addon.
 *
 * The adapter runs the loaders of the addon in the same way as the addon controller.
 * It gives the URLs that the addon puts in the public sitemap.xml of each site.
 * The addon serves sitemap.xml under the URL of each Statamic site. url() gives the one of the default site.
 */
class SitemapamicSitemapProvider implements SitemapProvider
{
    public function __construct(private SitemapUrlMapper $mapper) {}

    /**
     * The sitemap.xml of the default Statamic site, for example "https://example.com/sitemap.xml".
     */
    public function url(): ?string
    {
        return rtrim((string) Site::default()->absoluteUrl(), '/').'/sitemap.xml';
    }

    /**
     * Get the sitemap entries as a generator. A URL that occurs a second time is left out.
     *
     * @return \Generator<int, SitemapEntry>
     */
    public function entries(): iterable
    {
        /** @var list<SitemapamicUrl> $urls */
        $urls = $this->mapper->forEachSite(
            fn () => Sitemapamic::getLoaders()->map(fn ($loader) => $loader())->flatten(1)->filter(),
        );
        $seen = [];

        foreach ($urls as $url) {
            if (isset($seen[$url->loc])) {
                continue;
            }

            $seen[$url->loc] = true;
            $priority = $this->optional($url->priority);

            yield new SitemapEntry(
                url: $url->loc,
                lastModified: CarbonImmutable::parse($url->lastmod),
                changeFrequency: $this->optional($url->changefreq),
                priority: $priority === null ? null : (float) $priority,
                alternates: $this->alternates($url),
                ref: $this->mapper->ref($url->loc),
            );
        }
    }

    /**
     * Map the alternates of the URL. The alternate of the URL itself is left out.
     *
     * The locale of an alternate is the resolver locale of the entry at its URL.
     * An alternate URL that is not an entry has no locale, so the adapter leaves it out.
     * Sitemapamic added the alternates property in 3.5.0. With an older version, the URL has no alternates.
     * get_object_vars() does not give a property that the class does not declare, so the read is safe for both.
     *
     * @return list<Alternate>
     */
    private function alternates(SitemapamicUrl $url): array
    {
        $raw = get_object_vars($url)['alternates'] ?? [];
        $alternates = [];

        foreach (\is_array($raw) ? $raw : [] as $alternate) {
            $href = $alternate['href'] ?? null;

            if (! \is_string($href) || $href === $url->loc) {
                continue;
            }

            $ref = $this->mapper->ref($href);

            if ($ref === null) {
                continue;
            }

            $alternates[] = new Alternate($ref->locale, $href, $ref);
        }

        return $alternates;
    }

    /**
     * The addon uses false for a value that is not set. PHP gives it as "" in a string property.
     */
    private function optional(mixed $value): ?string
    {
        return $value === null || $value === false || $value === '' ? null : (string) $value;
    }
}
