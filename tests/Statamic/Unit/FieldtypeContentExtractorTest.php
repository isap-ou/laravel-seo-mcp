<?php

namespace Isapp\SeoMcp\Tests\Statamic\Unit;

use Isapp\SeoMcp\Content\Data\Block;
use Isapp\SeoMcp\Content\Data\BlockRole;
use Isapp\SeoMcp\Content\Data\Taxonomy;
use Isapp\SeoMcp\Statamic\Contracts\EntryContentExtractor;
use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Isapp\SeoMcp\Statamic\Defaults\FieldtypeContentExtractor;
use Isapp\SeoMcp\Statamic\Defaults\SiteEntryLocaleResolver;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;
use Statamic\Entries\Entry as EntryModel;
use Statamic\Facades\Entry;

class FieldtypeContentExtractorTest extends StatamicTestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('seo-mcp.roles', ['hero' => 'hero', 'faq_list' => 'faq']);
    }

    public function test_the_driver_binds_the_default(): void
    {
        $this->assertInstanceOf(FieldtypeContentExtractor::class, $this->extractor());
    }

    public function test_blocks_follow_the_blueprint_order_one_level_deep(): void
    {
        $types = array_map(fn (Block $b) => $b->type, $this->extractor()->blocks(Entry::find('home')));

        // The home entry has no faq_list set.
        $this->assertSame(['intro', 'body', 'quote', 'html_body', 'hero', 'meta', 'points', 'brand_color'], $types);
    }

    public function test_block_position_is_the_list_index_and_key_is_the_set_id_or_field_handle(): void
    {
        $blocks = $this->extractor()->blocks(Entry::find('home'));

        $this->assertSame(range(0, count($blocks) - 1), array_map(fn (Block $b) => $b->position, $blocks));
        $this->assertSame(
            ['intro', 'body', 'set-quote-1', 'html_body', 'set-hero-1', 'meta', 'points', 'brand_color'],
            array_map(fn (Block $b) => $b->key, $blocks),
        );
    }

    public function test_set_block_has_key_role_visible_and_raw_fields(): void
    {
        $hero = $this->blockOfType('home', 'hero');

        $this->assertSame('set-hero-1', $hero->key);
        $this->assertSame(BlockRole::Hero, $hero->role);
        $this->assertTrue($hero->visible);
        $this->assertNull($hero->heading);
        $this->assertNull($hero->items);
        $this->assertSame('Welcome', $hero->fields['heading']);
        $this->assertSame('Welcome', $hero->text);
        $this->assertSame('/assets/hero.jpg', $hero->media[0]->url);
        $this->assertSame('Hero image', $hero->media[0]->alt);
    }

    public function test_a_disabled_set_is_not_visible(): void
    {
        $hero = $this->blockOfType('about', 'hero');

        $this->assertSame('set-hero-off', $hero->key);
        $this->assertFalse($hero->visible);
    }

    public function test_bard_text_reads_prosemirror_and_html_strings(): void
    {
        $this->assertSame('Hello world', $this->blockOfType('home', 'body')->text);
        $this->assertSame('Title Para', $this->blockOfType('home', 'html_body')->text);
    }

    public function test_a_localizable_bard_field_has_no_fallback_to_the_origin(): void
    {
        // home-nl has no body of its own. The origin home has "Hello world".
        $body = $this->blockOfType('home-nl', 'body');

        $this->assertSame('', $body->text);
        $this->assertSame(['body' => []], $body->fields);
    }

    public function test_a_bard_set_is_a_block_with_the_text_of_its_fields(): void
    {
        $quote = $this->blockOfType('home', 'quote');

        $this->assertSame('A wise quote.', $quote->text);
        $this->assertSame(BlockRole::Other, $quote->role);
        $this->assertTrue($quote->visible);
        $this->assertSame('A wise quote.', $quote->fields['text']);
    }

    public function test_field_blocks_get_text_per_fieldtype(): void
    {
        $this->assertSame('Welcome to our site.', $this->blockOfType('home', 'intro')->text);
        $this->assertSame('A short note.', $this->blockOfType('home', 'meta')->text);
        $this->assertSame("Fast\nCheap", $this->blockOfType('home', 'points')->text);
        $this->assertSame(['points' => ['Fast', 'Cheap']], $this->blockOfType('home', 'points')->fields);
        $this->assertSame(['meta' => ['note' => 'A short note.']], $this->blockOfType('home', 'meta')->fields);
    }

    public function test_a_grid_inside_a_set_gives_the_text_of_its_rows(): void
    {
        $faq = $this->blockOfType('faq-page', 'faq_list');

        $this->assertSame(BlockRole::Faq, $faq->role);
        $this->assertNull($faq->items);
        $this->assertSame("What is SEO?\nSearch engine optimisation.", $faq->text);
    }

    public function test_no_fallback_for_localizable_fields_but_origin_for_non_localizable(): void
    {
        $this->assertSame('', $this->blockOfType('about-nl', 'intro')->text);
        $this->assertSame('#ff0000', $this->blockOfType('about-nl', 'brand_color')->text);
    }

    public function test_summary_is_empty_taxonomies_come_from_terms_extra_holds_fields_without_text(): void
    {
        $x = $this->extractor();

        $this->assertSame('', $x->summary(Entry::find('home')));
        $this->assertEquals([new Taxonomy('tags', ['SEO'])], $x->taxonomies(Entry::find('home')));
        // The term has no nl title.
        $this->assertEquals([new Taxonomy('tags', [''])], $x->taxonomies(Entry::find('home-nl')));
        $this->assertSame(['featured' => true, 'related' => ['card-1']], $x->extra(Entry::find('home')));
    }

    public function test_term_titles_use_the_site_of_the_resolver_locale(): void
    {
        // The resolver swaps the locales: an en site entry is "nl", an nl site entry is "en".
        $this->app->instance(EntryLocaleResolver::class, new class extends SiteEntryLocaleResolver
        {
            public function locale(EntryModel $entry): string
            {
                return $entry->site()->handle() === 'en' ? 'nl' : 'en';
            }
        });

        // The term has an en title only.
        $this->assertEquals([new Taxonomy('tags', [''])], $this->extractor()->taxonomies(Entry::find('home')));
        $this->assertEquals([new Taxonomy('tags', ['SEO'])], $this->extractor()->taxonomies(Entry::find('home-nl')));
    }

    public function test_term_titles_use_the_entry_site_when_no_site_has_the_resolver_locale(): void
    {
        $this->app->instance(EntryLocaleResolver::class, new class extends SiteEntryLocaleResolver
        {
            public function locale(EntryModel $entry): string
            {
                return 'de';
            }
        });

        $this->assertEquals([new Taxonomy('tags', ['SEO'])], $this->extractor()->taxonomies(Entry::find('home')));
        $this->assertEquals([new Taxonomy('tags', [''])], $this->extractor()->taxonomies(Entry::find('home-nl')));
    }

    public function test_an_unknown_set_keeps_its_type_and_raw_text(): void
    {
        $orphan = $this->blockOfType('about', 'orphan');

        $this->assertSame('set-orphan-1', $orphan->key);
        $this->assertSame(BlockRole::Other, $orphan->role);
        $this->assertSame("Orphan text\nDeep text", $orphan->text);
        $this->assertSame(['note' => 'Orphan text', 'nested' => ['deep' => 'Deep text']], $orphan->fields);
    }

    private function extractor(): EntryContentExtractor
    {
        return app(EntryContentExtractor::class);
    }

    private function blockOfType(string $entryId, string $type): Block
    {
        foreach ($this->extractor()->blocks(Entry::find($entryId)) as $block) {
            if ($block->type === $type) {
                return $block;
            }
        }

        $this->fail("The entry \"{$entryId}\" has no block of type \"{$type}\".");
    }
}
