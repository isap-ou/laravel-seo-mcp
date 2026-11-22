<?php

namespace Isapp\SeoMcp\Tests\Fixtures\Content;

use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;

class FakeContentProvider implements ContentProvider
{
    /**
     * @param  array<int, PageContent>  $pages
     * @param  array<int, PageListItem>  $items
     */
    public function __construct(
        private array $pages = [],
        private array $items = [],
    ) {}

    public function find(PageRef $ref): ?PageContent
    {
        foreach ($this->pages as $page) {
            if ($page->ref->type === $ref->type && $page->ref->id === $ref->id && $page->ref->locale === $ref->locale) {
                return $page;
            }
        }

        return null;
    }

    /**
     * @return iterable<PageListItem>
     */
    public function list(?string $locale = null, ?string $type = null, ?PageStatus $status = null): iterable
    {
        return array_values(array_filter($this->items, fn (PageListItem $item): bool => ($locale === null || $item->ref->locale === $locale)
            && ($type === null || $item->ref->type === $type)
            && ($status === null || $item->status === $status)));
    }
}
