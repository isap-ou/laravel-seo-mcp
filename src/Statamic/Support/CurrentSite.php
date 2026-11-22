<?php

namespace Isapp\SeoMcp\Statamic\Support;

use Statamic\Facades\Site;
use Statamic\Sites\Site as StatamicSite;

/**
 * Reads and writes the raw current site of the Statamic Sites singleton.
 *
 * Sites::current() gives the raw value, or the site of the request URL, or the default site.
 * Statamic has no getter for the raw value. Site::setCurrent() cannot set it back to null.
 * Without this class, a restore pins the current site, and later requests do not follow their URL.
 */
class CurrentSite
{
    /**
     * Get the raw current site. Null means that Statamic finds the site from the request URL.
     */
    public static function capture(): ?StatamicSite
    {
        return (fn () => $this->current)->call(Site::getFacadeRoot());
    }

    /**
     * Set the raw current site to a value from capture(). Null is a valid value.
     */
    public static function restore(?StatamicSite $site): void
    {
        (function (?StatamicSite $site) {
            $this->current = $site;
        })->call(Site::getFacadeRoot(), $site);
    }
}
