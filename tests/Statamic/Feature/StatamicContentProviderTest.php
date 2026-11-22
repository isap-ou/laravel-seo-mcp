<?php

namespace Isapp\SeoMcp\Tests\Statamic\Feature;

use Illuminate\Validation\ValidationException;
use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Statamic\StatamicContentProvider;
use Isapp\SeoMcp\Tests\Fixtures\Sitemap\FakeSitemapProvider;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;
use Mockery;

class StatamicContentProviderTest extends StatamicTestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('seo-mcp.roles', ['faq_list' => 'faq']);
    }

    public function test_the_driver_binds_the_content_provider(): void
    {
        $this->assertInstanceOf(StatamicContentProvider::class, app(ContentProvider::class));
    }

    public function test_find_an_origin_entry(): void
    {
        $json = $this->pageJson('pages', 'about', 'en');

        foreach ([
            '"ref":{"type":"pages","id":"about","locale":"en"}',
            '"group_id":"about"',
            '"url":"http:\/\/localhost\/about"',
            '"status":"published"',
            '"published_at":null',
            '"title":"About"',
            '"locale":"nl"',
        ] as $fragment) {
            $this->assertStringContainsString($fragment, $json);
        }
    }

    public function test_find_a_localization(): void
    {
        $json = $this->pageJson('pages', 'about-nl', 'nl');

        foreach (['"title":""', '"group_id":"about"', '"locale":"en"', 'http:\/\/localhost\/about'] as $fragment) {
            $this->assertStringContainsString($fragment, $json);
        }
    }

    public function test_a_dated_entry_has_a_published_date(): void
    {
        $json = $this->pageJson('blog', 'first-post', 'en');

        $this->assertStringContainsString('"published_at":"2025-01-15T00:00:00Z"', $json);
        $this->assertStringContainsString('"title":"First post"', $json);
    }

    public function test_a_ref_in_another_locale_than_the_entry_is_not_found(): void
    {
        $this->assertNull($this->find('pages', 'about', 'nl'));
    }

    public function test_a_ref_with_another_type_than_the_collection_is_not_found(): void
    {
        $this->assertNull($this->find('blog', 'about', 'en'));
    }

    public function test_route_less_collections_are_not_pages(): void
    {
        $this->assertNull($this->find('cards', 'card-1', 'en'));
        $this->assertSame([], $this->listKeys(type: 'cards'));
        $this->assertNotContains('cards/card-1/en', $this->listKeys());
    }

    public function test_list_filters_by_type_and_locale(): void
    {
        $this->assertEqualsCanonicalizing(['blog/first-post/en', 'blog/future-post/en'], $this->listKeys(type: 'blog'));
        $this->assertEqualsCanonicalizing(
            ['pages/home-nl/nl', 'pages/about-nl/nl', 'pages/broken-nl/nl'],
            $this->listKeys(locale: 'nl', type: 'pages'),
        );
    }

    public function test_statuses_map_to_page_status(): void
    {
        foreach ([
            'future-post' => PageStatus::Scheduled,
            'old-news' => PageStatus::Expired,
            'drafty' => PageStatus::Draft,
        ] as $id => $status) {
            $keys = $this->listKeys(status: $status);

            $this->assertCount(1, $keys, $status->value);
            $this->assertStringContainsString("/{$id}/", $keys[0]);
        }

        $published = implode(',', $this->listKeys(status: PageStatus::Published));
        $this->assertStringContainsString('first-post', $published);

        foreach (['future-post', 'old-news', 'drafty'] as $notPublished) {
            $this->assertStringNotContainsString($notPublished, $published);
        }
    }

    public function test_list_returns_a_generator(): void
    {
        $this->assertInstanceOf(\Generator::class, app(ContentProvider::class)->list());
    }

    public function test_indexable_comes_only_from_the_sitemap(): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([new SitemapEntry('http://localhost/about', null)]));

        $items = $this->indexableByKey();

        $this->assertTrue($items['pages/about/en']);
        // The home page is published, but it is not in the sitemap.
        $this->assertFalse($items['pages/home/en']);
        $this->assertFalse($items['pages/about-nl/nl']);
    }

    public function test_list_reads_the_sitemap_one_time(): void
    {
        $sitemap = Mockery::mock(SitemapProvider::class);
        $sitemap->shouldReceive('entries')->once()->andReturn([new SitemapEntry('http://localhost/about', null)]);
        $this->app->instance(SitemapProvider::class, $sitemap);

        $this->assertNotEmpty($this->indexableByKey());
    }

    public function test_indexable_is_false_without_a_sitemap(): void
    {
        $this->assertFalse($this->app->bound(SitemapProvider::class));

        $items = $this->indexableByKey();

        $this->assertNotEmpty($items);
        $this->assertSame([false], array_values(array_unique($items)));
    }

    public function test_a_redirect_entry_has_its_own_url_and_is_never_indexable(): void
    {
        // The fixture entry "moved" redirects to /about with status 301. The sitemap lists both URLs.
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([
            new SitemapEntry('http://localhost/moved', null),
            new SitemapEntry('http://localhost/about', null),
        ]));

        $this->assertSame('http://localhost/moved', $this->find('pages', 'moved', 'en')?->url);

        $moved = null;

        foreach (app(ContentProvider::class)->list('en', 'pages') as $item) {
            if ($item->ref->id === 'moved') {
                $moved = $item;
            }
        }

        $this->assertNotNull($moved);
        $this->assertSame('http://localhost/moved', $moved->url);
        $this->assertFalse($moved->indexable);
        $this->assertTrue($this->indexableByKey()['pages/about/en']);
    }

    public function test_faq_role_without_items_fails_the_dto_check(): void
    {
        // Review Focus 5: the default extractor gives no FAQ items. The DTO check reports it, so the contract
        // API can answer with an error and not with an invalid page.
        $page = $this->find('pages', 'faq-page', 'en');

        $this->assertNotNull($page);

        try {
            PageContent::validate($page->toArray());
            $this->fail('The FAQ block without items passed the check.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('items field is required when', implode(' ', $e->validator->errors()->all()));
        }
    }

    private function find(string $type, string $id, string $locale): ?PageContent
    {
        return app(ContentProvider::class)->find(new PageRef($type, $id, $locale));
    }

    private function pageJson(string $type, string $id, string $locale): string
    {
        $page = $this->find($type, $id, $locale);

        $this->assertNotNull($page, "Page not found: {$type}/{$id}/{$locale}");

        return (string) json_encode($page->toArray());
    }

    /**
     * @return list<string> "type/id/locale" of each listed page
     */
    private function listKeys(?string $locale = null, ?string $type = null, ?PageStatus $status = null): array
    {
        $keys = [];

        foreach (app(ContentProvider::class)->list($locale, $type, $status) as $item) {
            $keys[] = "{$item->ref->type}/{$item->ref->id}/{$item->ref->locale}";
        }

        return $keys;
    }

    /**
     * @return array<string, bool> "type/id/locale" => indexable
     */
    private function indexableByKey(): array
    {
        $items = [];

        foreach (app(ContentProvider::class)->list() as $item) {
            $this->assertInstanceOf(PageListItem::class, $item);
            $items["{$item->ref->type}/{$item->ref->id}/{$item->ref->locale}"] = $item->indexable;
        }

        return $items;
    }
}
