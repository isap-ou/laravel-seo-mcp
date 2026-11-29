<?php

namespace Isapp\SeoMcp\Tests\Feature\Http;

use Carbon\CarbonImmutable;
use Illuminate\Testing\TestResponse;
use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Content\Data\Block;
use Isapp\SeoMcp\Content\Data\BlockRole;
use Isapp\SeoMcp\Content\Data\FaqItem;
use Isapp\SeoMcp\Content\Data\MediaItem;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Content\Data\PageSeo;
use Isapp\SeoMcp\Content\Data\Taxonomy;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Tests\Fixtures\Content\ChunkedContentProvider;
use Isapp\SeoMcp\Tests\Fixtures\Content\FakeContentProvider;
use Isapp\SeoMcp\Tests\Fixtures\Sitemap\FakeSitemapProvider;
use Isapp\SeoMcp\Tests\TestCase;
use Mockery;

/**
 * The routes sitemap, pages and page of the contract API. The tests come from the tools get-sitemap, list-pages and
 * get-page-content of the package 0.x (commit 05b77ee): the hub now calls these routes.
 */
class ContentApiTest extends TestCase
{
    private const TOKEN = 'test-token-1234567890';

    protected function defineEnvironment($app): void
    {
        $app['config']->set('seo-mcp.token', self::TOKEN);
        $app['config']->set('seo-mcp.locales', ['en', 'nl']);
        $app['config']->set('app.url', 'https://example.test');
    }

    public function test_the_sitemap_pages_through_the_entries(): void
    {
        $this->bindSitemapWith(1500);

        $response = $this->hub('/seo-mcp/sitemap?offset=1000');

        $response->assertOk()->assertJson(['total' => 1500, 'offset' => 1000, 'limit' => 200]);
        $this->assertCount(200, $response->json('entries'));
        $this->assertSame('https://example.test/p/1000', $response->json('entries.0.url'));
        $response->assertHeader('X-SeoMcp-Protocol', '1.3');
    }

    public function test_the_sitemap_gives_the_entry_shape(): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([
            new SitemapEntry('https://example.test/en/a', null, null, 0.5, [], new PageRef('page', '1', 'en')),
        ]));

        $this->hub('/seo-mcp/sitemap')->assertOk()->assertExactJson([
            'total' => 1,
            'offset' => 0,
            'limit' => 200,
            'entries' => [[
                'url' => 'https://example.test/en/a',
                'last_modified' => null,
                'change_frequency' => null,
                'priority' => 0.5,
                'alternates' => [],
                'ref' => ['type' => 'page', 'id' => '1', 'locale' => 'en'],
            ]],
        ]);
    }

    public function test_the_sitemap_counts_every_entry_when_the_generator_keys_repeat(): void
    {
        $this->app->instance(SitemapProvider::class, new class implements SitemapProvider
        {
            public function entries(): iterable
            {
                yield from [new SitemapEntry('https://example.test/a', null)];
                yield from [new SitemapEntry('https://example.test/b', null)];
            }

            public function url(): ?string
            {
                return null;
            }
        });

        $this->hub('/seo-mcp/sitemap')->assertOk()->assertJson(['total' => 2, 'entries' => [['url' => 'https://example.test/a'], ['url' => 'https://example.test/b']]]);
    }

    public function test_the_sitemap_checks_the_paging(): void
    {
        $this->bindSitemapWith(10);

        $this->hub('/seo-mcp/sitemap?limit=5000')->assertStatus(422)->assertJsonValidationErrors(['limit']);
        $this->hub('/seo-mcp/sitemap?offset=-1')->assertStatus(422)->assertJsonValidationErrors(['offset']);
    }

    public function test_the_sitemap_filters_by_the_locale_of_the_ref(): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([
            new SitemapEntry('https://example.test/en/a', null, ref: new PageRef('page', '1', 'en')),
            new SitemapEntry('https://example.test/nl/a', null, ref: new PageRef('page', '1', 'nl')),
            new SitemapEntry('https://example.test/en/blog?page=2', null),
        ]));

        $response = $this->hub('/seo-mcp/sitemap?locale=nl');

        $response->assertOk()->assertJson(['total' => 1, 'entries' => [['url' => 'https://example.test/nl/a']]]);
        $this->hub('/seo-mcp/sitemap')->assertOk()->assertJson(['total' => 3]);
        $this->hub('/seo-mcp/sitemap?locale=de')->assertStatus(422)->assertJsonValidationErrors(['locale' => 'The locale must be one of the site locales: en, nl.']);
    }

    public function test_an_invalid_sitemap_entry_gets_500(): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([
            new SitemapEntry('https://example.test/de/a', null, null, null, [], new PageRef('page', '1', 'de')),
        ]));

        $this->hub('/seo-mcp/sitemap')
            ->assertStatus(500)
            ->assertJson(['message' => 'SitemapProvider returned an invalid entry (https://example.test/de/a): The selected ref.locale is invalid.']);
    }

    public function test_the_sitemap_without_a_provider_gets_501(): void
    {
        $this->hub('/seo-mcp/sitemap')
            ->assertStatus(501)
            ->assertJson(['message' => 'SitemapProvider is not bound. Bind an implementation in your service provider.']);
    }

    public function test_the_pages_pass_the_filters_to_the_provider(): void
    {
        $provider = Mockery::mock(ContentProvider::class);
        $provider->shouldReceive('list')->once()->with('nl', 'article', PageStatus::Draft)->andReturn([]);
        $this->app->instance(ContentProvider::class, $provider);

        $this->hub('/seo-mcp/pages?locale=nl&type=article&status=draft')
            ->assertOk()
            ->assertExactJson(['total' => 0, 'offset' => 0, 'limit' => 200, 'pages' => []]);
    }

    public function test_the_pages_without_filters_pass_nulls(): void
    {
        $provider = Mockery::mock(ContentProvider::class);
        $provider->shouldReceive('list')->once()->with(null, null, null)->andReturn([]);
        $this->app->instance(ContentProvider::class, $provider);

        $this->hub('/seo-mcp/pages')->assertOk()->assertJson(['total' => 0]);
    }

    public function test_the_pages_page_through_the_items_and_give_updated_at(): void
    {
        $this->app->instance(ContentProvider::class, new ChunkedContentProvider([
            [$this->listItem('1'), $this->listItem('2')],
            [$this->listItem('3'), $this->listItem('4')],
        ]));

        $response = $this->hub('/seo-mcp/pages?offset=1&limit=2');

        $response->assertOk()->assertJson(['total' => 4, 'offset' => 1, 'limit' => 2]);
        $this->assertSame(['2', '3'], array_column(array_column($response->json('pages'), 'ref'), 'id'));
        $this->assertSame('2026-03-02T08:00:00Z', $response->json('pages.0.updated_at'));
        $this->assertSame('2', $response->json('pages.0.group_id'));
    }

    public function test_the_pages_check_the_input_before_the_provider_is_called(): void
    {
        $provider = Mockery::mock(ContentProvider::class);
        $provider->shouldNotReceive('list');
        $this->app->instance(ContentProvider::class, $provider);

        $this->hub('/seo-mcp/pages?locale=de')->assertStatus(422)->assertJsonValidationErrors(['locale' => 'The locale must be one of the site locales: en, nl.']);
        $this->hub('/seo-mcp/pages?status=archived')->assertStatus(422)->assertJsonValidationErrors(['status']);
        $this->hub('/seo-mcp/pages?limit=5000')->assertStatus(422)->assertJsonValidationErrors(['limit']);
    }

    public function test_an_invalid_page_item_gets_500(): void
    {
        $this->app->instance(ContentProvider::class, new FakeContentProvider([], [
            new PageListItem(new PageRef('page', '1', 'de'), '1', null, PageStatus::Draft, false, null, null, []),
        ]));

        $this->hub('/seo-mcp/pages')
            ->assertStatus(500)
            ->assertJson(['message' => 'ContentProvider returned an invalid page: The selected ref.locale is invalid.']);
    }

    public function test_one_page_gives_the_content_shape(): void
    {
        $faq = new Block('54:1', 1, 'faq', BlockRole::Faq, true, 'FAQ', 'Q A', [new FaqItem('Q', 'A')], [], []);
        $this->app->instance(ContentProvider::class, new FakeContentProvider([$this->pageContent([$faq])]));

        $response = $this->hub('/seo-mcp/page?type=page&id=1&locale=en');

        $response->assertOk()->assertJson([
            'ref' => ['type' => 'page', 'id' => '1', 'locale' => 'en'],
            'published_at' => '2026-03-01T10:00:00Z',
            'blocks' => [['role' => 'faq', 'items' => [['question' => 'Q', 'answer' => 'A']]]],
        ]);
    }

    public function test_one_page_gives_empty_fields_and_extra_as_json_objects(): void
    {
        $hero = new Block('54:0', 0, 'hero', BlockRole::Hero, true, null, 'x', null, [], []);
        $this->app->instance(ContentProvider::class, new FakeContentProvider([$this->pageContent([$hero])]));

        $body = (string) $this->hub('/seo-mcp/page?type=page&id=1&locale=en')->assertOk()->getContent();

        $this->assertStringContainsString('"fields":{}', $body);
        $this->assertStringContainsString('"extra":{}', $body);
    }

    public function test_one_page_accepts_empty_faq_media_and_taxonomy_values(): void
    {
        $faq = new Block('54:1', 1, 'faq', BlockRole::Faq, true, null, 'Q', [new FaqItem('Q', '')], [], [new MediaItem('/a.jpg')]);
        $page = $this->pageContent([$faq]);
        $page->taxonomies = [new Taxonomy('tags', [])];
        $this->app->instance(ContentProvider::class, new FakeContentProvider([$page]));

        $this->hub('/seo-mcp/page?type=page&id=1&locale=en')->assertOk()->assertJson([
            'blocks' => [['items' => [['question' => 'Q', 'answer' => '']], 'media' => [['url' => '/a.jpg', 'alt' => '']]]],
            'taxonomies' => [['name' => 'tags', 'terms' => []]],
        ]);
    }

    public function test_an_id_with_a_slash_reaches_the_provider(): void
    {
        $provider = Mockery::mock(ContentProvider::class);
        $provider->shouldReceive('find')->once()->withArgs(fn (PageRef $ref): bool => $ref->id === 'docs/setup')->andReturn(null);
        $this->app->instance(ContentProvider::class, $provider);

        $this->hub('/seo-mcp/page?'.http_build_query(['type' => 'page', 'id' => 'docs/setup', 'locale' => 'en']))
            ->assertNotFound()
            ->assertJson(['message' => 'Page not found: page/docs/setup/en']);
    }

    public function test_a_page_with_a_different_ref_gets_500(): void
    {
        $provider = Mockery::mock(ContentProvider::class);
        $provider->shouldReceive('find')->once()->andReturn($this->pageContent([]));
        $this->app->instance(ContentProvider::class, $provider);

        $this->hub('/seo-mcp/page?type=page&id=1&locale=nl')
            ->assertStatus(500)
            ->assertJson(['message' => 'ContentProvider returned a different page: page/1/en for the request page/1/nl']);
    }

    public function test_an_invalid_block_gets_500(): void
    {
        $faq = new Block('54:1', 1, 'faq', BlockRole::Faq, true, null, 'q a', null, [], []);
        $this->app->instance(ContentProvider::class, new FakeContentProvider([$this->pageContent([$faq])]));

        // PageContent::validate() names the nested block field by its full path.
        $this->hub('/seo-mcp/page?type=page&id=1&locale=en')
            ->assertStatus(500)
            ->assertJson(['message' => 'ContentProvider returned an invalid page: The blocks.0.items field is required when blocks.0.role is faq.']);
    }

    public function test_one_page_checks_the_input(): void
    {
        $this->app->instance(ContentProvider::class, new FakeContentProvider);

        $this->hub('/seo-mcp/page')->assertStatus(422)->assertJsonValidationErrors(['type', 'id', 'locale']);
        $this->hub('/seo-mcp/page?type=page&id=1&locale=de')->assertStatus(422)->assertJsonValidationErrors(['locale']);
    }

    public function test_the_content_routes_without_a_provider_get_501(): void
    {
        $message = ['message' => 'ContentProvider is not bound. Bind an implementation in your service provider.'];

        $this->hub('/seo-mcp/pages')->assertStatus(501)->assertJson($message);
        $this->hub('/seo-mcp/page?type=page&id=1&locale=en')->assertStatus(501)->assertJson($message);
    }

    public function test_the_entry_source_without_statamic_gets_501(): void
    {
        // Also with a locale that is not a site locale: the site has no entry source at all.
        $this->hub('/seo-mcp/entry-source?type=page&id=1&locale=de')
            ->assertStatus(501)
            ->assertJson(['message' => 'The entry source needs Statamic 6, but the Statamic driver is not active on this site.']);
    }

    public function test_the_content_routes_need_the_token(): void
    {
        $this->getJson('/seo-mcp/sitemap')->assertStatus(401);
        $this->getJson('/seo-mcp/pages')->assertStatus(401);
        $this->getJson('/seo-mcp/page?type=page&id=1&locale=en')->assertStatus(401);
        $this->getJson('/seo-mcp/entry-source?type=page&id=1&locale=en')->assertStatus(401);
    }

    private function hub(string $uri): TestResponse
    {
        return $this->getJson($uri, ['X-SeoMcp-Token' => self::TOKEN]);
    }

    /**
     * Bind a FakeSitemapProvider with $count entries "https://example.test/p/{n}", from n = 0.
     */
    private function bindSitemapWith(int $count): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider(array_map(
            fn (int $n): SitemapEntry => new SitemapEntry("https://example.test/p/{$n}", null),
            range(0, $count - 1),
        )));
    }

    private function listItem(string $id): PageListItem
    {
        return new PageListItem(new PageRef('page', $id, 'en'), $id, null, PageStatus::Draft, false, null, CarbonImmutable::parse('2026-03-02T08:00:00Z'), []);
    }

    /**
     * @param  array<int, Block>  $blocks
     */
    private function pageContent(array $blocks): PageContent
    {
        return new PageContent(
            ref: new PageRef('page', '1', 'en'),
            groupId: '1',
            url: 'https://example.test/en/page',
            status: PageStatus::Published,
            publishedAt: CarbonImmutable::parse('2026-03-01T10:00:00Z'),
            updatedAt: null,
            title: 'Page',
            summary: '',
            seo: new PageSeo,
            taxonomies: [],
            alternates: [],
            blocks: $blocks,
        );
    }
}
