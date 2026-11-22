<?php

namespace Isapp\SeoMcp\Statamic\Defaults;

use Isapp\SeoMcp\Content\Data\PageSeo;
use Isapp\SeoMcp\Statamic\Contracts\SeoResolver;
use Statamic\Entries\Entry;

/**
 * The default SeoResolver. It returns empty SEO values for each entry.
 */
class EmptySeoResolver implements SeoResolver
{
    public function seo(Entry $entry): PageSeo
    {
        return new PageSeo;
    }
}
