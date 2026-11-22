<?php

namespace Isapp\SeoMcp\Statamic\Sitemap;

use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Statamic\Support\CurrentSite;
use Isapp\SeoMcp\Statamic\Support\EntryFinder;
use Statamic\Entries\Entry;
use Statamic\Facades\Entry as EntryFacade;
use Statamic\Facades\Site;
use Statamic\Sites\Site as StatamicSite;
use Statamic\Structures\Page;

/**
 * Helps the sitemap adapters run a sitemap builder and map its URLs to page refs.
 */
class SitemapUrlMapper
{
    public function __construct(private EntryFinder $finder) {}

    /**
     * Get the page ref of the entry at the URL, or null.
     *
     * The site is the Statamic site with the longest URL that prefixes the URL.
     * A URL that is not an entry URI of that site gives null, for example a term or a pagination URL.
     */
    public function ref(string $loc): ?PageRef
    {
        $site = Site::findByUrl($loc);

        if (! $site instanceof StatamicSite) {
            return null;
        }

        $entry = EntryFacade::findByUri($site->relativePath($loc), $site->handle());

        // An entry of a collection with a structure comes back as a structure page.
        if ($entry instanceof Page) {
            $entry = $entry->entry();
        }

        return $entry instanceof Entry ? $this->finder->ref($entry) : null;
    }

    /**
     * Run the builder one time for each Statamic site, with that site as the current site.
     *
     * The sitemap builders give only the URLs of the current site. This method reads the result of each run
     * before it goes to the next site. It sets the raw previous current site again at the end,
     * also when the builder throws an exception. A null value stays null.
     * Then Statamic finds the current site from the request URL again.
     *
     * @template TItem
     *
     * @param  callable(): iterable<TItem>  $build
     * @return list<TItem>
     */
    public function forEachSite(callable $build): iterable
    {
        $previous = CurrentSite::capture();
        $items = [];

        try {
            foreach (Site::all() as $site) {
                Site::setCurrent($site->handle());

                foreach ($build() as $item) {
                    $items[] = $item;
                }
            }
        } finally {
            CurrentSite::restore($previous);
        }

        return $items;
    }
}
