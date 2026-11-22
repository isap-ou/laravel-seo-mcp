<?php

namespace Isapp\SeoMcp\Tests\Fixtures\Sitemap;

use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Sitemap\SitemapProvider;

class FakeSitemapProvider implements SitemapProvider
{
    /**
     * @param  array<int, SitemapEntry>  $entries
     */
    public function __construct(private array $entries) {}

    /**
     * @return iterable<SitemapEntry>
     */
    public function entries(): iterable
    {
        return $this->entries;
    }
}
