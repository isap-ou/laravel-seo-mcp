<?php

namespace Isapp\SeoMcp\Statamic\Sitemap;

use ArrayObject;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use Isapp\SeoMcp\Page\Data\Alternate;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use MityDigital\Sitemapamic\Facades\Sitemapamic;
use MityDigital\Sitemapamic\Models\SitemapamicUrl;
use MityDigital\Sitemapamic\Support\Content\SourceResolver;
use MityDigital\Sitemapamic\Support\Content\UrlIterator;
use MityDigital\Sitemapamic\Support\SiteViews;
use Statamic\Facades\Site;
use Statamic\Sites\Site as StatamicSite;

/**
 * Reads the sitemap of the mitydigital/sitemapamic addon, version 3.5 or 4.
 *
 * Version 3.5: the adapter runs the loaders of the addon in the same way as the addon controller.
 * Version 4: the adapter reads the sources of the addon in the same way as the addon sitemap builder.
 * In both versions, it gives the URLs that the addon puts in the public sitemap.xml of each site.
 * The addon serves sitemap.xml under the URL of each Statamic site. url() gives the one of the default site.
 */
class SitemapamicSitemapProvider implements SitemapProvider
{
    public function __construct(private SitemapUrlMapper $mapper, private Container $container) {}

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
        $seen = [];

        foreach ($this->urls() as $url) {
            if (isset($seen[$url->loc])) {
                continue;
            }

            $seen[$url->loc] = true;
            $priority = $this->optional($url->priority);
            $lastModified = $this->optional($url->lastmod);

            yield new SitemapEntry(
                url: $url->loc,
                lastModified: $lastModified === null ? null : CarbonImmutable::parse($lastModified),
                changeFrequency: $this->optional($url->changefreq),
                priority: $priority === null ? null : (float) $priority,
                alternates: $this->alternates($url),
                ref: $this->mapper->ref($url->loc),
            );
        }
    }

    /**
     * Get the URLs of all Statamic sites from the installed version of the addon.
     *
     * Version 4 has the class UrlIterator. Version 3.5 does not have it.
     *
     * @return list<SitemapamicUrl>
     */
    private function urls(): array
    {
        if (class_exists(UrlIterator::class)) {
            return $this->mapper->forEachSite(fn () => $this->siteUrls(Site::current()));
        }

        // Version 3.5 only. Version 4 removed getLoaders(), and PHPStan reads version 4.
        return $this->mapper->forEachSite(
            fn () => Sitemapamic::getLoaders()->map(fn ($loader) => $loader())->flatten(1)->filter(), // @phpstan-ignore staticMethod.notFound
        );
    }

    /**
     * Get the URLs of one site with version 4 of the addon.
     *
     * The method does the same steps as the addon sitemap builder: it resolves the sources of the site
     * and reads the URLs of each source. The sources share one term date cache, as in the builder.
     * SiteViews::use() makes the site current and puts the view folders of the site first.
     * The addon checks the template of each entry with these view folders.
     *
     * @return list<SitemapamicUrl>
     */
    private function siteUrls(StatamicSite $site): array
    {
        $resolver = $this->container->make(SourceResolver::class);
        $iterator = $this->container->make(UrlIterator::class);

        return $this->container->make(SiteViews::class)->use($site, function () use ($site, $resolver, $iterator): array {
            $termDates = new ArrayObject;
            $urls = [];

            foreach ($resolver->resolve($site) as $source) {
                foreach ($iterator->forSource($source, $termDates) as $url) {
                    $urls[] = $url;
                }
            }

            return $urls;
        });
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
