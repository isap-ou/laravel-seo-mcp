<?php

namespace Isapp\SeoMcp\Content;

use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;

interface ContentProvider
{
    /**
     * Get the content of one page in one locale, or null when the page does not exist.
     */
    public function find(PageRef $ref): ?PageContent;

    /**
     * Get every page in any status. A null filter does not filter.
     *
     * @return iterable<PageListItem>
     */
    public function list(?string $locale = null, ?string $type = null, ?PageStatus $status = null): iterable;
}
