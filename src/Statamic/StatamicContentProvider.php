<?php

namespace Isapp\SeoMcp\Statamic;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Page\Data\Alternate;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Statamic\Contracts\EntryContentExtractor;
use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Isapp\SeoMcp\Statamic\Contracts\SeoResolver;
use Isapp\SeoMcp\Statamic\Support\EntryFinder;
use Statamic\Entries\Collection as StatamicCollection;
use Statamic\Entries\Entry;

/**
 * The ContentProvider of the Statamic driver.
 *
 * A page is an entry of a collection that has a route.
 * The content parts come from the bound EntryContentExtractor and SeoResolver.
 * The locales and the alternates come from the bound EntryLocaleResolver.
 */
class StatamicContentProvider implements ContentProvider
{
    public function __construct(
        private EntryFinder $finder,
        private EntryLocaleResolver $resolver,
        private EntryContentExtractor $extractor,
        private SeoResolver $seo,
    ) {}

    public function find(PageRef $ref): ?PageContent
    {
        $entry = $this->finder->find($ref);

        if ($entry === null) {
            return null;
        }

        return new PageContent(
            ref: $this->finder->ref($entry),
            groupId: $this->resolver->groupId($entry),
            url: $this->url($entry),
            status: $this->finder->status($entry),
            publishedAt: $this->publishedAt($entry),
            updatedAt: $this->updatedAt($entry),
            title: $this->title($entry),
            summary: $this->extractor->summary($entry),
            seo: $this->seo->seo($entry),
            taxonomies: $this->extractor->taxonomies($entry),
            alternates: $this->alternates($entry),
            blocks: $this->extractor->blocks($entry),
            extra: $this->extractor->extra($entry),
        );
    }

    /**
     * Get the pages as a generator.
     *
     * The generator reads the bound SitemapProvider one time, when the iteration starts.
     * A page is indexable when its URL is in the sitemap and it is not a redirect entry.
     * Without a bound SitemapProvider, no page is indexable.
     *
     * @return \Generator<int, PageListItem>
     */
    public function list(?string $locale = null, ?string $type = null, ?PageStatus $status = null): iterable
    {
        $collections = $this->finder->pageCollections();

        if ($type !== null) {
            $collections = $collections->filter(fn (StatamicCollection $collection) => $collection->handle() === $type);
        }

        if ($collections->isEmpty()) {
            return;
        }

        $sitemapUrls = $this->sitemapUrls();

        foreach ($this->entries($collections) as $entry) {
            if ($locale !== null && $this->resolver->locale($entry) !== $locale) {
                continue;
            }

            $entryStatus = $this->finder->status($entry);

            if ($status !== null && $entryStatus !== $status) {
                continue;
            }

            $url = $this->url($entry);

            yield new PageListItem(
                ref: $this->finder->ref($entry),
                groupId: $this->resolver->groupId($entry),
                url: $url,
                status: $entryStatus,
                // A redirect entry gives a 3xx response. So it is never indexable.
                indexable: $url !== null && ! $entry->isRedirect() && isset($sitemapUrls[$url]),
                publishedAt: $this->publishedAt($entry),
                updatedAt: $this->updatedAt($entry),
                alternates: $this->alternates($entry),
            );
        }
    }

    /**
     * Read the entries of the collections lazily, one collection after the other.
     *
     * @param  Collection<int, StatamicCollection>  $collections
     * @return \Generator<int, Entry>
     */
    private function entries(Collection $collections): \Generator
    {
        foreach ($collections as $collection) {
            foreach ($collection->queryEntries()->lazy() as $entry) {
                if ($entry instanceof Entry) {
                    yield $entry;
                }
            }
        }
    }

    /**
     * Get the URL of the entry itself. An entry with no route for its site has no URL.
     *
     * For a redirect entry, absoluteUrl() gives the redirect target. This method never gives the target.
     */
    private function url(Entry $entry): ?string
    {
        $url = (string) $entry->absoluteUrlWithoutRedirect();

        return $url === '' ? null : $url;
    }

    /**
     * Read the title with no fallback to the origin.
     *
     * A localizable title field, or no title field in the blueprint, gives the value of the entry itself.
     * A non-localizable title field gives the value of the origin, because Statamic keeps it there.
     */
    private function title(Entry $entry): string
    {
        $field = $entry->blueprint()->field('title');
        $title = $field !== null && ! $field->isLocalizable() ? $entry->value('title') : $entry->get('title');

        return \is_scalar($title) ? (string) $title : '';
    }

    /**
     * Statamic gives a date only for an entry of a dated collection.
     */
    private function publishedAt(Entry $entry): ?CarbonImmutable
    {
        return $entry->date()?->toImmutable();
    }

    private function updatedAt(Entry $entry): CarbonImmutable
    {
        return $entry->lastModified()->toImmutable();
    }

    /**
     * Get one Alternate for each translation with a URL. A translation without a URL has no alternate.
     *
     * @return list<Alternate>
     */
    private function alternates(Entry $entry): array
    {
        $alternates = [];

        foreach ($this->resolver->translations($entry) as $locale => $translation) {
            $url = $this->url($translation);

            if ($url === null) {
                continue;
            }

            $alternates[] = new Alternate((string) $locale, $url, $this->finder->ref($translation));
        }

        return $alternates;
    }

    /**
     * Get the URLs of the bound sitemap as array keys. Without a bound SitemapProvider, the result is empty.
     *
     * @return array<string, true>
     */
    private function sitemapUrls(): array
    {
        if (! app()->bound(SitemapProvider::class)) {
            return [];
        }

        $urls = [];

        foreach (app(SitemapProvider::class)->entries() as $entry) {
            $urls[$entry->url] = true;
        }

        return $urls;
    }
}
