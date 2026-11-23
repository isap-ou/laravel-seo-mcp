<?php

namespace Isapp\SeoMcp\Tests\Feature\Testing;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Content\Data\Block;
use Isapp\SeoMcp\Content\Data\BlockRole;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Content\Data\PageSeo;
use Isapp\SeoMcp\Html\Data\RenderedHtml;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Testing\AssertsSeoMcpContracts;
use Isapp\SeoMcp\Tests\Fixtures\Content\FakeContentProvider;
use Isapp\SeoMcp\Tests\Fixtures\Html\CallbackHtmlRenderer;
use Isapp\SeoMcp\Tests\Fixtures\Html\FakeHtmlRenderer;
use Isapp\SeoMcp\Tests\Fixtures\Sitemap\FakeSitemapProvider;
use Isapp\SeoMcp\Tests\TestCase;
use PHPUnit\Framework\AssertionFailedError;

class AssertsSeoMcpContractsTest extends TestCase
{
    use AssertsSeoMcpContracts;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('seo-mcp.locales', ['en', 'nl']);
    }

    public function test_good_fakes_pass_every_assertion(): void
    {
        $this->bindGoodFakes();

        $this->assertSitemapContract();
        $this->assertContentContract(new PageRef('page', '1', 'en'));
        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'title');
        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'summary');
        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'seo.title');
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '1', 'nl'));
    }

    public function test_sitemap_ref_missing_from_page_list_fails(): void
    {
        $this->bindSitemap([new SitemapEntry('https://example.test/en/a', null, null, null, [], new PageRef('page', '404', 'en'))]);
        $this->bindContent(items: []);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('page/404/en');
        $this->assertSitemapContract();
    }

    public function test_sitemap_ref_of_a_draft_page_fails(): void
    {
        $this->bindSitemap([$this->sitemapEntry('https://example.test/en/page', new PageRef('page', '1', 'en'))]);
        $this->bindContent(items: [$this->listItem(new PageRef('page', '1', 'en'), PageStatus::Draft)]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('draft');
        $this->assertSitemapContract();
    }

    public function test_sitemap_with_a_repeated_url_fails(): void
    {
        $this->bindSitemap([
            $this->sitemapEntry('https://example.test/en/blog', null),
            $this->sitemapEntry('https://example.test/en/blog', null),
        ]);
        $this->bindContent();

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('https://example.test/en/blog');
        $this->assertSitemapContract();
    }

    public function test_sitemap_entry_that_is_not_a_sitemap_entry_fails(): void
    {
        $this->bindSitemap([['url' => 'https://example.test/en/blog']]);
        $this->bindContent();

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('is not a SitemapEntry');
        $this->assertSitemapContract();
    }

    public function test_invalid_sitemap_entry_fails(): void
    {
        $this->bindSitemap([$this->sitemapEntry('https://example.test/de/page', new PageRef('page', '1', 'de'))]);
        $this->bindContent(items: [$this->listItem(new PageRef('page', '1', 'de'), PageStatus::Published)]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('The selected ref.locale is invalid.');
        $this->assertSitemapContract();
    }

    public function test_unknown_page_fails_the_content_contract(): void
    {
        $this->bindContent();

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('page/1/en');
        $this->assertContentContract(new PageRef('page', '1', 'en'));
    }

    public function test_page_with_another_ref_fails_the_content_contract(): void
    {
        $this->app->instance(ContentProvider::class, new class($this->pageContent(new PageRef('page', '2', 'en'))) implements ContentProvider
        {
            public function __construct(private PageContent $page) {}

            public function find(PageRef $ref): ?PageContent
            {
                return $this->page;
            }

            public function list(?string $locale = null, ?string $type = null, ?PageStatus $status = null): iterable
            {
                return [];
            }
        });

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('another ref');
        $this->assertContentContract(new PageRef('page', '1', 'en'));
    }

    public function test_invalid_page_fails_the_content_contract(): void
    {
        $faqWithoutItems = new Block('54:1', 1, 'faq', BlockRole::Faq, true, null, 'q a', null, [], []);
        $this->bindContent(pages: [$this->pageContent(new PageRef('page', '1', 'en'), blocks: [$faqWithoutItems])]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('The blocks.0.items field is required when blocks.0.role is faq.');
        $this->assertContentContract(new PageRef('page', '1', 'en'));
    }

    public function test_title_from_a_fallback_locale_fails(): void
    {
        $this->bindContent(pages: [$this->pageContent(new PageRef('page', '1', 'nl'), title: 'Page')]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('The field "title" of the page page/1/nl must be ""');
        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'title');
    }

    public function test_seo_title_from_a_fallback_locale_fails(): void
    {
        $this->bindContent(pages: [$this->pageContent(new PageRef('page', '1', 'nl'), title: '', seo: new PageSeo(title: 'Page'))]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('The field "seo.title" of the page page/1/nl must be ""');
        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'seo.title');
    }

    public function test_no_locale_fallback_fails_for_an_unknown_field(): void
    {
        $this->bindContent(pages: [$this->pageContent(new PageRef('page', '1', 'nl'), title: '')]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('has no field "seo.heading"');
        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'seo.heading');
    }

    public function test_empty_extra_field_passes_the_no_locale_fallback_check(): void
    {
        $this->bindContent(pages: [$this->pageContent(new PageRef('page', '1', 'nl'), title: '', extra: ['subtitle' => ''])]);

        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'extra.subtitle');
    }

    public function test_extra_field_from_a_fallback_locale_fails(): void
    {
        $this->bindContent(pages: [$this->pageContent(new PageRef('page', '1', 'nl'), title: '', extra: ['subtitle' => 'Subtitle'])]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('The field "extra.subtitle" of the page page/1/nl must be ""');
        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'extra.subtitle');
    }

    public function test_no_locale_fallback_fails_for_an_unknown_extra_field(): void
    {
        $this->bindContent(pages: [$this->pageContent(new PageRef('page', '1', 'nl'), title: '', extra: ['subtitle' => ''])]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('has no field "extra.tagline"');
        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'extra.tagline');
    }

    public function test_empty_block_field_passes_the_no_locale_fallback_check(): void
    {
        $this->bindContent(pages: [$this->pageContent(new PageRef('page', '1', 'nl'), title: '', blocks: [$this->heroBlock(['title' => ''])])]);

        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'blocks.0.fields.title');
    }

    public function test_block_field_from_a_fallback_locale_fails(): void
    {
        $this->bindContent(pages: [$this->pageContent(new PageRef('page', '1', 'nl'), title: '', blocks: [$this->heroBlock(['title' => 'Welcome'])])]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('The field "blocks.0.fields.title" of the page page/1/nl must be ""');
        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'blocks.0.fields.title');
    }

    public function test_no_locale_fallback_fails_for_an_unknown_block_field(): void
    {
        $this->bindContent(pages: [$this->pageContent(new PageRef('page', '1', 'nl'), title: '', blocks: [$this->heroBlock(['title' => ''])])]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('has no field "blocks.0.fields.subtitle"');
        $this->assertNoLocaleFallback(new PageRef('page', '1', 'nl'), 'blocks.0.fields.subtitle');
    }

    public function test_a_sitemap_url_that_is_not_absolute_fails(): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([new SitemapEntry('https://example.test/en/a', null)], '/sitemap.xml'));
        $this->bindContent();

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('SitemapProvider::url() returned "/sitemap.xml"');
        $this->assertSitemapContract();
    }

    public function test_an_absolute_sitemap_url_passes(): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([new SitemapEntry('https://example.test/en/a', null)], 'https://example.test/sitemap.xml'));
        $this->bindContent();

        $this->assertSitemapContract();
    }

    public function test_empty_and_valid_markets_pass(): void
    {
        $this->assertMarketsConfig();

        config()->set('seo-mcp.markets', ['nl' => ['countries' => ['BE', 'NL'], 'bing_countries' => ['NL']]]);

        $this->assertMarketsConfig();
    }

    public function test_a_market_with_a_lower_case_country_fails(): void
    {
        config()->set('seo-mcp.markets', ['nl' => ['countries' => ['be']]]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Market "nl": The countries.0 field format is invalid.');
        $this->assertMarketsConfig();
    }

    public function test_markets_without_language_keys_fail(): void
    {
        config()->set('seo-mcp.markets', [['countries' => ['BE']]]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('the language as the key');
        $this->assertMarketsConfig();
    }

    public function test_the_ai_visibility_config_passes_empty_and_valid(): void
    {
        $this->assertAiVisibilityConfig();

        config()->set('seo-mcp.ai_visibility.prompts', ['q' => ['prompt' => 'Which agency?', 'country' => 'BE']]);

        $this->assertAiVisibilityConfig();
    }

    public function test_an_ai_visibility_prompt_without_text_fails(): void
    {
        config()->set('seo-mcp.ai_visibility.prompts', ['q' => ['country' => 'BE']]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('seo-mcp.ai_visibility is not valid');
        $this->assertAiVisibilityConfig();
    }

    public function test_empty_sitemap_fails(): void
    {
        $this->bindSitemap([]);
        $this->bindContent();

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('SitemapProvider::entries() returned no entries.');
        $this->assertSitemapContract();
    }

    public function test_renderer_that_sets_the_ref_locale_and_does_not_restore_it_fails(): void
    {
        $this->bindRenderer(function (PageRef $ref): ?RenderedHtml {
            app()->setLocale($ref->locale);

            return $this->fakeRenderer()->renderPage($ref);
        });

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('did not restore the app state');
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '1', 'nl'));
    }

    public function test_render_check_with_a_ref_in_the_app_locale_fails(): void
    {
        $this->app->instance(HtmlRenderer::class, new FakeHtmlRenderer);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Use a ref in another locale than the app locale "en"');
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '1', 'en'));
    }

    public function test_renderer_that_changes_locale_fails(): void
    {
        $this->bindRenderer(function (PageRef $ref): ?RenderedHtml {
            app()->setLocale('fr');

            return $this->fakeRenderer()->renderPage($ref);
        });

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('did not restore the app state');
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '1', 'nl'));
    }

    public function test_renderer_that_replaces_the_request_fails(): void
    {
        $this->bindRenderer(function (PageRef $ref): ?RenderedHtml {
            app()->instance('request', Request::create('https://example.test/en/page'));

            return $this->fakeRenderer()->renderPage($ref);
        });

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('did not restore the app state');
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '1', 'nl'));
    }

    public function test_renderer_that_changes_the_current_url_fails(): void
    {
        $this->bindRenderer(function (PageRef $ref): ?RenderedHtml {
            url()->setRequest(Request::create('https://example.test/en/page'));

            return $this->fakeRenderer()->renderPage($ref);
        });

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('did not restore the app state');
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '1', 'nl'));
    }

    public function test_renderer_that_changes_the_app_locale_config_fails(): void
    {
        $this->bindRenderer(function (PageRef $ref): ?RenderedHtml {
            config()->set('app.locale', 'nl');

            return $this->fakeRenderer()->renderPage($ref);
        });

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('did not restore the app state');
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '1', 'nl'));
    }

    public function test_renderer_that_returns_null_fails(): void
    {
        $this->bindRenderer(fn (PageRef $ref): ?RenderedHtml => null);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('returned no HTML');
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '1', 'nl'));
    }

    public function test_renderer_that_returns_a_404_fails(): void
    {
        $this->bindRenderer(fn (PageRef $ref): ?RenderedHtml => new RenderedHtml(
            ref: $ref,
            url: 'https://example.test/nl/page',
            status: PageStatus::Published,
            statusCode: 404,
            renderedAt: CarbonImmutable::parse('2026-11-05T10:00:00Z'),
            html: '<!doctype html>',
        ));

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('404');
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '1', 'nl'));
    }

    private function bindGoodFakes(): void
    {
        $en = new PageRef('page', '1', 'en');
        $nl = new PageRef('page', '1', 'nl');

        $this->bindSitemap([
            $this->sitemapEntry('https://example.test/en/page', $en),
            $this->sitemapEntry('https://example.test/en/blog?page=2', null),
        ]);
        $this->bindContent(
            pages: [
                $this->pageContent($en, title: 'Page', summary: 'Summary', seo: new PageSeo(title: 'Page | Example')),
                $this->pageContent($nl, title: '', summary: '', seo: new PageSeo),
            ],
            items: [
                $this->listItem($en, PageStatus::Published),
                $this->listItem($nl, PageStatus::Draft),
            ],
        );
        $this->app->instance(HtmlRenderer::class, $this->fakeRenderer());
    }

    /**
     * @param  array<int, mixed>  $entries
     */
    private function bindSitemap(array $entries): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider($entries));
    }

    /**
     * @param  array<int, PageContent>  $pages
     * @param  array<int, PageListItem>  $items
     */
    private function bindContent(array $pages = [], array $items = []): void
    {
        $this->app->instance(ContentProvider::class, new FakeContentProvider($pages, $items));
    }

    /**
     * @param  \Closure(PageRef): ?RenderedHtml  $render
     */
    private function bindRenderer(\Closure $render): void
    {
        $this->app->instance(HtmlRenderer::class, new CallbackHtmlRenderer($render));
    }

    private function fakeRenderer(): FakeHtmlRenderer
    {
        return new FakeHtmlRenderer(['page/1/nl' => 'https://example.test/nl/page']);
    }

    private function sitemapEntry(string $url, ?PageRef $ref): SitemapEntry
    {
        return new SitemapEntry($url, null, null, null, [], $ref);
    }

    private function listItem(PageRef $ref, PageStatus $status): PageListItem
    {
        return new PageListItem($ref, $ref->id, null, $status, $status === PageStatus::Published, null, null, []);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function heroBlock(array $fields): Block
    {
        return new Block('12:1', 1, 'hero', BlockRole::Hero, true, null, '', null, $fields, []);
    }

    /**
     * @param  array<int, Block>  $blocks
     * @param  array<string, mixed>  $extra
     */
    private function pageContent(
        PageRef $ref,
        string $title = 'Page',
        string $summary = '',
        ?PageSeo $seo = null,
        array $blocks = [],
        array $extra = [],
    ): PageContent {
        return new PageContent(
            ref: $ref,
            groupId: $ref->id,
            url: "https://example.test/{$ref->locale}/page",
            status: PageStatus::Published,
            publishedAt: CarbonImmutable::parse('2026-03-01T10:00:00Z'),
            updatedAt: null,
            title: $title,
            summary: $summary,
            seo: $seo ?? new PageSeo,
            taxonomies: [],
            alternates: [],
            blocks: $blocks,
            extra: $extra,
        );
    }
}
