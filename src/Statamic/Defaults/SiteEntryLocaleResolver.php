<?php

namespace Isapp\SeoMcp\Statamic\Defaults;

use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Statamic\Entries\Entry;
use Statamic\Facades\Site;

/**
 * The default EntryLocaleResolver.
 *
 * The locale of an entry is the language of its Statamic site.
 * The translations of an entry are its root entry and the descendants of that root.
 */
class SiteEntryLocaleResolver implements EntryLocaleResolver
{
    public function locales(): array
    {
        return Site::all()
            ->map(fn ($site) => $site->lang())
            ->unique()
            ->values()
            ->all();
    }

    public function locale(Entry $entry): string
    {
        return $entry->site()->lang();
    }

    public function groupId(Entry $entry): string
    {
        return (string) $entry->root()->id();
    }

    public function translations(Entry $entry): iterable
    {
        $root = $entry->root();

        foreach ([$root, ...$root->descendants()->values()->all()] as $translation) {
            if ($translation->id() === $entry->id()) {
                continue;
            }

            // Two sites can share one language. Then the generator yields a repeated key.
            yield $this->locale($translation) => $translation;
        }
    }
}
