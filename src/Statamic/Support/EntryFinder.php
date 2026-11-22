<?php

namespace Isapp\SeoMcp\Statamic\Support;

use Illuminate\Support\Collection;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Statamic\Entries\Collection as StatamicCollection;
use Statamic\Entries\Entry;
use Statamic\Facades\Collection as CollectionFacade;
use Statamic\Facades\Entry as EntryFacade;

/**
 * Maps Statamic entries to page refs and back.
 *
 * A page is an entry of a collection that has a route. The ref type is the collection handle.
 * The ref id is the entry id. The ref locale comes from the bound EntryLocaleResolver.
 */
class EntryFinder
{
    public function __construct(private EntryLocaleResolver $resolver) {}

    /**
     * Get the collections that have a route for one or more sites.
     *
     * @return Collection<int, StatamicCollection>
     */
    public function pageCollections(): Collection
    {
        return CollectionFacade::all()
            ->filter(fn (StatamicCollection $collection) => $this->isPageCollection($collection))
            ->values();
    }

    /**
     * Get the entry of the ref, or null.
     *
     * The entry must be in a page collection with the handle of the ref type.
     * The resolver locale of the entry must be the ref locale. There is no fallback to another locale.
     */
    public function find(PageRef $ref): ?Entry
    {
        $entry = EntryFacade::find($ref->id);

        if (! $entry instanceof Entry) {
            return null;
        }

        $collection = $entry->collection();

        if ($entry->collectionHandle() !== $ref->type || $collection === null || ! $this->isPageCollection($collection)) {
            return null;
        }

        if ($this->resolver->locale($entry) !== $ref->locale) {
            return null;
        }

        return $entry;
    }

    public function ref(Entry $entry): PageRef
    {
        return new PageRef($entry->collectionHandle(), (string) $entry->id(), $this->resolver->locale($entry));
    }

    /**
     * Map the Statamic status to the PageStatus case with the same name.
     */
    public function status(Entry $entry): PageStatus
    {
        return PageStatus::from($entry->status());
    }

    private function isPageCollection(StatamicCollection $collection): bool
    {
        return $collection->routes()->filter()->isNotEmpty();
    }
}
