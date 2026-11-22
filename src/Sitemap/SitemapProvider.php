<?php

namespace Isapp\SeoMcp\Sitemap;

use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;

interface SitemapProvider
{
    /**
     * Get the URLs that crawlers get, including listing and pagination URLs.
     *
     * @return iterable<SitemapEntry>
     */
    public function entries(): iterable;
}
