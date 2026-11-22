<?php

namespace Isapp\SeoMcp\Tests\Unit\Content;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Content\Data\Block;
use Isapp\SeoMcp\Content\Data\BlockRole;
use Isapp\SeoMcp\Content\Data\MediaItem;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Content\Data\PageSeo;
use Isapp\SeoMcp\Content\Data\Taxonomy;
use Isapp\SeoMcp\Html\Data\RenderedHtml;
use Isapp\SeoMcp\Page\Data\Alternate;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Isapp\SeoMcp\Tests\TestCase;

class PageContentTest extends TestCase
{
    public function test_page_content_serialises_to_the_spec_shape(): void
    {
        $array = $this->samplePageContent()->toArray();
        $this->assertSame(['ref', 'group_id', 'url', 'status', 'published_at', 'updated_at', 'title', 'summary', 'seo', 'taxonomies', 'alternates', 'blocks', 'extra'], array_keys($array));
        $this->assertSame(['type' => 'service', 'id' => '17', 'locale' => 'nl'], $array['ref']);
        $this->assertSame('2026-03-01T10:00:00Z', $array['published_at']);
        $this->assertSame('features', $array['blocks'][0]['role']);
    }

    public function test_nested_shapes_follow_the_spec(): void
    {
        $array = $this->samplePageContent()->toArray();

        $this->assertSame(['title', 'description', 'keywords', 'canonical', 'robots'], array_keys($array['seo']));
        $this->assertSame([['name' => 'tags', 'terms' => ['Laravel']]], $array['taxonomies']);
        $this->assertSame(['locale' => 'en', 'url' => 'https://example.test/en/service', 'ref' => ['type' => 'service', 'id' => '17', 'locale' => 'en']], $array['alternates'][0]);
        $this->assertSame(['key', 'position', 'type', 'role', 'visible', 'heading', 'text', 'items', 'fields', 'media'], array_keys($array['blocks'][0]));
        $this->assertNull($array['blocks'][0]['items']);
        $this->assertSame([['url' => 'https://example.test/a.png', 'alt' => 'A']], $array['blocks'][0]['media']);
        $this->assertSame('2026-10-30T08:12:00Z', $array['updated_at']);
    }

    public function test_date_format_ignores_the_global_laravel_data_config(): void
    {
        config()->set('data.date_format', 'd.m.Y');
        $this->assertSame('2026-03-01T10:00:00Z', $this->samplePageContent()->toArray()['published_at']);
    }

    public function test_date_output_is_converted_to_utc(): void
    {
        $content = $this->samplePageContent();
        $content->publishedAt = CarbonImmutable::parse('2026-03-01T12:00:00+02:00');

        $this->assertSame('2026-03-01T10:00:00Z', $content->toArray()['published_at']);
    }

    public function test_page_content_round_trips_through_from(): void
    {
        // "fields" and "extra" are objects in the array, so the test compares the JSON.
        $content = $this->samplePageContent();
        $this->assertSame($content->toJson(), PageContent::from($content->toArray())->toJson());
    }

    public function test_empty_fields_and_extra_serialise_as_json_objects(): void
    {
        $content = $this->samplePageContent();
        $content->blocks[0]->fields = [];

        $json = $content->toJson();

        $this->assertStringContainsString('"fields":{}', $json);
        $this->assertStringContainsString('"extra":{}', $json);
        $this->assertStringNotContainsString('"fields":[]', $json);
        $this->assertStringNotContainsString('"extra":[]', $json);
        $this->assertStringContainsString('"fields":{"raw":"data"}', $this->samplePageContent()->toJson());
    }

    public function test_page_content_with_object_fields_and_extra_passes_validation(): void
    {
        config()->set('seo-mcp.locales', ['nl', 'en']);
        $content = $this->samplePageContent();
        $content->blocks[0]->fields = [];

        PageContent::validate($content->toArray());
        $this->addToAssertionCount(1);
    }

    public function test_page_list_item_serialises_to_the_spec_shape(): void
    {
        $item = new PageListItem(
            new PageRef('service', '17', 'nl'),
            '17',
            null,
            PageStatus::Draft,
            false,
            null,
            CarbonImmutable::parse('2026-10-30T08:12:00Z'),
            [],
        );
        $array = $item->toArray();

        $this->assertSame(['ref', 'group_id', 'url', 'status', 'indexable', 'published_at', 'updated_at', 'alternates'], array_keys($array));
        $this->assertNull($array['url']);
        $this->assertSame('draft', $array['status']);
        $this->assertNull($array['published_at']);
        $this->assertSame($array, PageListItem::from($array)->toArray());
    }

    public function test_rendered_html_serialises_to_the_spec_shape(): void
    {
        $rendered = new RenderedHtml(
            new PageRef('article', '17', 'en'),
            'https://example.test/en/article',
            PageStatus::Published,
            200,
            CarbonImmutable::parse('2026-11-05T10:00:00Z'),
            '<!doctype html><title>x</title>',
        );
        $array = $rendered->toArray();

        $this->assertSame(['ref', 'url', 'status', 'status_code', 'rendered_at', 'html'], array_keys($array));
        $this->assertSame(200, $array['status_code']);
        $this->assertSame('2026-11-05T10:00:00Z', $array['rendered_at']);
        $this->assertSame($array, RenderedHtml::from($array)->toArray());
    }

    public function test_rendered_html_except_html_drops_the_html_key(): void
    {
        $rendered = new RenderedHtml(null, 'https://example.test/en', PageStatus::Published, 200, CarbonImmutable::parse('2026-11-05T10:00:00Z'), '<html></html>');
        $array = $rendered->except('html')->toArray();

        $this->assertSame(['ref', 'url', 'status', 'status_code', 'rendered_at'], array_keys($array));
        $this->assertNull($array['ref']);
    }

    private function samplePageContent(): PageContent
    {
        return new PageContent(
            ref: new PageRef('service', '17', 'nl'),
            groupId: '17',
            url: 'https://example.test/nl/service',
            status: PageStatus::Published,
            publishedAt: CarbonImmutable::parse('2026-03-01T10:00:00Z'),
            updatedAt: CarbonImmutable::parse('2026-10-30T08:12:00Z'),
            title: 'Service',
            summary: 'Summary',
            seo: new PageSeo('SEO title', 'SEO description', 'a, b'),
            taxonomies: [new Taxonomy('tags', ['Laravel'])],
            alternates: [new Alternate('en', 'https://example.test/en/service', new PageRef('service', '17', 'en'))],
            blocks: [
                new Block('54:0', 0, 'client_pains', BlockRole::Features, true, 'Heading', 'plain text', null, ['raw' => 'data'], [new MediaItem('https://example.test/a.png', 'A')]),
            ],
            extra: [],
        );
    }
}
