<?php

namespace Isapp\SeoMcp\Statamic\Contracts;

use Isapp\SeoMcp\Content\Data\Block;
use Isapp\SeoMcp\Content\Data\Taxonomy;
use Statamic\Entries\Entry;

/**
 * Reads the page content of a Statamic entry.
 *
 * The extractor never falls back to another locale. A missing translated value is "".
 */
interface EntryContentExtractor
{
    /**
     * Get the short summary of the entry.
     */
    public function summary(Entry $entry): string;

    /**
     * Get the content blocks of the entry in page order.
     *
     * @return list<Block>
     */
    public function blocks(Entry $entry): array;

    /**
     * Get the taxonomies of the entry with their terms.
     *
     * @return list<Taxonomy>
     */
    public function taxonomies(Entry $entry): array;

    /**
     * Get the other values of the entry that the page content does not cover.
     *
     * @return array<string, mixed>
     */
    public function extra(Entry $entry): array;
}
