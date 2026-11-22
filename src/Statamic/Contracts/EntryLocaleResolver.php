<?php

namespace Isapp\SeoMcp\Statamic\Contracts;

use Statamic\Entries\Entry;

/**
 * Maps Statamic entries to site locales and translation groups.
 *
 * The default reads the Statamic sites and the entry origins.
 * A project with its own locale structure binds its own implementation.
 */
interface EntryLocaleResolver
{
    /**
     * Get the site locales, for example ['en', 'nl'].
     *
     * @return list<string>
     */
    public function locales(): array;

    /**
     * Get the locale of the entry.
     */
    public function locale(Entry $entry): string;

    /**
     * Get the id that all translations of the entry share.
     */
    public function groupId(Entry $entry): string;

    /**
     * Get the other translations of the entry. The result does not contain the entry itself.
     *
     * The result can be a generator with repeated keys. Read it with foreach.
     *
     * @return iterable<string, Entry> locale => entry
     */
    public function translations(Entry $entry): iterable;
}
