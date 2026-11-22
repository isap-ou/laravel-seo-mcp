<?php

namespace Isapp\SeoMcp\Tests\Unit\Content;

use Illuminate\Validation\ValidationException;
use Isapp\SeoMcp\Content\Data\Block;
use Isapp\SeoMcp\Content\Data\BlockRole;
use Isapp\SeoMcp\Content\Data\FaqItem;
use Isapp\SeoMcp\Content\Data\MediaItem;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageSeo;
use Isapp\SeoMcp\Content\Data\Taxonomy;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Isapp\SeoMcp\Tests\TestCase;

class BlockTest extends TestCase
{
    public function test_faq_block_without_items_fails_validation(): void
    {
        $block = new Block('54:1', 1, 'faq', BlockRole::Faq, true, null, 'q a', null, [], []);
        try {
            Block::validate($block->toArray());
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }
    }

    public function test_non_faq_block_with_items_fails_validation(): void
    {
        $block = new Block('54:0', 0, 'hero', BlockRole::Hero, true, null, 'x', [new FaqItem('q', 'a')], [], []);
        try {
            Block::validate($block->toArray());
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(['items'], array_keys($e->errors()));
        }
    }

    public function test_faq_block_with_items_passes_validation(): void
    {
        $block = new Block('54:1', 1, 'faq', BlockRole::Faq, true, null, 'q a', [new FaqItem('q', 'a')], [], []);

        $this->assertSame('faq', Block::validate($block->toArray())['role']);
    }

    public function test_non_faq_block_without_items_passes_validation(): void
    {
        $block = new Block('54:0', 0, 'hero', BlockRole::Hero, true, null, 'x', null, [], []);

        $this->assertSame('hero', Block::validate($block->toArray())['role']);
    }

    public function test_empty_free_form_values_pass_validation(): void
    {
        config()->set('seo-mcp.locales', ['en']);
        $block = new Block('54:0', 0, 'hero', BlockRole::Hero, true, null, '', null, [], []);
        $content = new PageContent(new PageRef('page', '1', 'en'), '1', null, PageStatus::Draft, null, null, '', '', new PageSeo, [], [], [$block], []);

        PageContent::validate($content->toArray());
        Block::validate($block->toArray());
        $this->addToAssertionCount(1);
    }

    public function test_empty_faq_media_and_taxonomy_values_pass_validation(): void
    {
        config()->set('seo-mcp.locales', ['en']);
        $faq = new Block('54:1', 1, 'faq', BlockRole::Faq, true, null, '', [new FaqItem('', '')], [], [new MediaItem('/a.jpg')]);
        $content = new PageContent(new PageRef('page', '1', 'en'), '1', null, PageStatus::Draft, null, null, '', '', new PageSeo, [new Taxonomy('tags', [])], [], [$faq], []);

        PageContent::validate($content->toArray());
        $this->addToAssertionCount(1);
    }

    public function test_role_comes_from_config_and_unmapped_type_is_other(): void
    {
        config()->set('seo-mcp.roles', ['client_pains' => 'features']);
        $this->assertSame(BlockRole::Features, BlockRole::forType('client_pains'));
        $this->assertSame(BlockRole::Other, BlockRole::forType('unknown'));
    }

    public function test_role_in_config_can_be_an_enum_instance_or_a_string(): void
    {
        config()->set('seo-mcp.roles', ['client_pains' => BlockRole::Features, 'faq_list' => 'faq']);
        $this->assertSame(BlockRole::Features, BlockRole::forType('client_pains'));
        $this->assertSame(BlockRole::Faq, BlockRole::forType('faq_list'));
    }

    public function test_invalid_role_in_config_is_reported(): void
    {
        config()->set('seo-mcp.roles', ['x' => 'banner']);
        $this->expectExceptionMessage('Unknown role "banner" for block type "x"');
        BlockRole::forType('x');
    }

    public function test_locale_outside_config_fails_validation(): void
    {
        config()->set('seo-mcp.locales', ['en']);
        try {
            PageRef::validate(['type' => 'page', 'id' => '1', 'locale' => 'de']);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(['locale'], array_keys($e->errors()));
        }
    }

    public function test_missing_locale_fails_validation(): void
    {
        try {
            PageRef::validate(['type' => 'page', 'id' => '1']);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(['locale'], array_keys($e->errors()));
        }
    }

    public function test_locale_in_config_passes_validation(): void
    {
        config()->set('seo-mcp.locales', ['en', 'de']);

        $this->assertSame('de', PageRef::validate(['type' => 'page', 'id' => '1', 'locale' => 'de'])['locale']);
    }
}
