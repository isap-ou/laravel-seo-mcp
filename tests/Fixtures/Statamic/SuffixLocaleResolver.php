<?php

namespace Isapp\SeoMcp\Tests\Fixtures\Statamic;

use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Statamic\Entries\Entry;

/**
 * A project resolver: the collection handle suffix gives the locale.
 *
 * A collection "pages_nl" holds "nl" entries. A collection "pages_de" holds "de" entries.
 * A collection without a suffix holds "en" entries.
 * The locales differ from the Statamic sites, so a test can tell this resolver from the default.
 * There are no translations. Each entry is its own group.
 */
class SuffixLocaleResolver implements EntryLocaleResolver
{
    public function locales(): array
    {
        return ['en', 'nl', 'de'];
    }

    public function locale(Entry $entry): string
    {
        foreach (['nl', 'de'] as $locale) {
            if (str_ends_with($entry->collectionHandle(), '_'.$locale)) {
                return $locale;
            }
        }

        return 'en';
    }

    public function groupId(Entry $entry): string
    {
        return (string) $entry->id();
    }

    public function translations(Entry $entry): iterable
    {
        return [];
    }
}
