<?php

namespace Isapp\SeoMcp\Tests\Fixtures\Content;

use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;

/**
 * A content provider that yields its items from a generator, one chunk after the other.
 * Each "yield from" starts the keys at 0 again, so the keys repeat.
 */
class ChunkedContentProvider implements ContentProvider
{
    /**
     * @param  array<int, array<int, PageListItem>>  $chunks
     */
    public function __construct(private array $chunks) {}

    public function find(PageRef $ref): ?PageContent
    {
        return null;
    }

    /**
     * @return iterable<PageListItem>
     */
    public function list(?string $locale = null, ?string $type = null, ?PageStatus $status = null): iterable
    {
        foreach ($this->chunks as $chunk) {
            yield from $chunk;
        }
    }
}
