<?php

namespace Isapp\SeoMcp\Tests\Unit\Sitemap;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Page\Data\Alternate;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Tests\TestCase;

class SitemapEntryTest extends TestCase
{
    public function test_sitemap_entry_without_ref_serialises_ref_as_null(): void
    {
        $entry = new SitemapEntry('https://example.test/en/blog?page=2', null, null, 0.5, [], null);
        $this->assertNull($entry->toArray()['ref']);
    }

    public function test_optional_constructor_params_have_defaults(): void
    {
        $entry = new SitemapEntry('https://example.test/en', null);

        $this->assertSame([
            'url' => 'https://example.test/en',
            'last_modified' => null,
            'change_frequency' => null,
            'priority' => null,
            'alternates' => [],
            'ref' => null,
        ], $entry->toArray());
    }

    public function test_sitemap_entry_serialises_to_the_spec_shape(): void
    {
        $entry = new SitemapEntry(
            'https://example.test/en/blog?page=2',
            CarbonImmutable::parse('2026-10-30T08:12:00Z'),
            null,
            0.5,
            [new Alternate('nl', 'https://example.test/nl/blog?page=2')],
            null,
        );

        $this->assertSame([
            'url' => 'https://example.test/en/blog?page=2',
            'last_modified' => '2026-10-30T08:12:00Z',
            'change_frequency' => null,
            'priority' => 0.5,
            'alternates' => [['locale' => 'nl', 'url' => 'https://example.test/nl/blog?page=2', 'ref' => null]],
            'ref' => null,
        ], $entry->toArray());
    }
}
