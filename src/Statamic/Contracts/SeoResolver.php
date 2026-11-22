<?php

namespace Isapp\SeoMcp\Statamic\Contracts;

use Isapp\SeoMcp\Content\Data\PageSeo;
use Statamic\Entries\Entry;

/**
 * Reads the SEO values of a Statamic entry.
 *
 * The driver does not know the SEO field names of a site. A project binds its own resolver.
 */
interface SeoResolver
{
    public function seo(Entry $entry): PageSeo;
}
