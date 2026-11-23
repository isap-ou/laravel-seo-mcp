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

    /**
     * Get the public absolute URL of the sitemap that the site submits to search engines, for example
     * "https://example.com/sitemap.xml". Null when the site has no public sitemap file.
     *
     * The hub compares it with the sitemaps that Google Search Console knows (the sitemaps-status tool).
     */
    public function url(): ?string;
}
