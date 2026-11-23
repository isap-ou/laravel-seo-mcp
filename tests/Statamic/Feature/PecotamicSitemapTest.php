<?php

namespace Isapp\SeoMcp\Tests\Statamic\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Statamic\Sitemap\PecotamicSitemapProvider;
use Isapp\SeoMcp\Statamic\Sitemap\SitemapUrlMapper;
use Isapp\SeoMcp\Statamic\Support\CurrentSite;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;
use Pecotamic\Sitemap\Sitemap;
use Pecotamic\Sitemap\SitemapEntry as PecotamicEntry;
use RuntimeException;
use Statamic\Facades\Site;

class PecotamicSitemapTest extends StatamicTestCase
{
    public function test_pecotamic_entries_map_to_refs_including_a_mounted_collection(): void
    {
        config()->set('pecotamic.sitemap.entry_types', ['pages', 'blog']);

        $byUrl = collect($this->entries())->keyBy->url;

        $this->assertSame(['type' => 'blog', 'id' => 'first-post', 'locale' => 'en'], $byUrl['http://localhost/blog/first-post']->ref->toArray());
        $this->assertSame(['type' => 'pages', 'id' => 'about-nl', 'locale' => 'nl'], $byUrl['http://localhost/nl/about']->ref->toArray());
        $this->assertArrayNotHasKey('http://localhost/blog/future-post', $byUrl->all());
        $this->assertArrayNotHasKey('http://localhost/drafty', $byUrl->all());
    }

    public function test_the_builder_values_map_to_the_entry(): void
    {
        config()->set('pecotamic.sitemap.entry_types', ['pages']);

        $about = collect($this->entries())->firstWhere('url', 'http://localhost/about');

        $this->assertInstanceOf(CarbonImmutable::class, $about->lastModified);
        $this->assertNull($about->changeFrequency);
        $this->assertSame(0.8, $about->priority);
        $this->assertSame([], $about->alternates);
    }

    public function test_a_url_that_two_sites_give_occurs_one_time(): void
    {
        config()->set('pecotamic.sitemap.entry_types', ['pages']);
        Sitemap::addEntries(fn () => [new PecotamicEntry('http://localhost/extra')]);

        $urls = array_map(fn (SitemapEntry $entry) => $entry->url, $this->entries());

        $this->assertSame(1, count(array_keys($urls, 'http://localhost/extra', true)));
        $this->assertSame(array_values(array_unique($urls)), $urls);
        $this->assertNull(collect($this->entries())->firstWhere('url', 'http://localhost/extra')->ref);
    }

    public function test_a_nested_page_of_a_structured_collection_gets_a_ref(): void
    {
        $mapper = app(SitemapUrlMapper::class);

        $this->assertSame(['type' => 'docs', 'id' => 'docs-guide', 'locale' => 'en'], $mapper->ref('http://localhost/guide')?->toArray());
        $this->assertSame(['type' => 'docs', 'id' => 'docs-setup', 'locale' => 'en'], $mapper->ref('http://localhost/guide/setup')?->toArray());
        $this->assertSame(['type' => 'docs', 'id' => 'docs-setup-nl', 'locale' => 'nl'], $mapper->ref('http://localhost/nl/gids/installatie')?->toArray());
    }

    public function test_an_entry_mounted_under_a_structured_page_gets_a_ref(): void
    {
        $mapper = app(SitemapUrlMapper::class);

        $this->assertSame(['type' => 'releases', 'id' => 'release-v1', 'locale' => 'en'], $mapper->ref('http://localhost/guide/updates/v1')?->toArray());
        $this->assertSame(['type' => 'releases', 'id' => 'release-v1-nl', 'locale' => 'nl'], $mapper->ref('http://localhost/nl/gids/updates/v1')?->toArray());
    }

    public function test_pecotamic_gives_the_refs_of_a_structured_collection(): void
    {
        config()->set('pecotamic.sitemap.entry_types', ['docs', 'releases']);

        $refs = collect($this->entries())->mapWithKeys(fn (SitemapEntry $entry) => [$entry->url => $entry->ref?->toArray()])->all();

        $this->assertSame([
            'http://localhost/guide' => ['type' => 'docs', 'id' => 'docs-guide', 'locale' => 'en'],
            'http://localhost/guide/setup' => ['type' => 'docs', 'id' => 'docs-setup', 'locale' => 'en'],
            'http://localhost/guide/updates' => ['type' => 'docs', 'id' => 'docs-updates', 'locale' => 'en'],
            'http://localhost/guide/updates/v1' => ['type' => 'releases', 'id' => 'release-v1', 'locale' => 'en'],
            'http://localhost/nl/gids' => ['type' => 'docs', 'id' => 'docs-guide-nl', 'locale' => 'nl'],
            'http://localhost/nl/gids/installatie' => ['type' => 'docs', 'id' => 'docs-setup-nl', 'locale' => 'nl'],
            'http://localhost/nl/gids/updates' => ['type' => 'docs', 'id' => 'docs-updates-nl', 'locale' => 'nl'],
            'http://localhost/nl/gids/updates/v1' => ['type' => 'releases', 'id' => 'release-v1-nl', 'locale' => 'nl'],
        ], collect($refs)->sortKeys()->all());
    }

    public function test_a_url_without_an_entry_gets_a_null_ref(): void
    {
        $this->assertNull(app(SitemapUrlMapper::class)->ref('http://localhost/no-such-page'));
        $this->assertNull(app(SitemapUrlMapper::class)->ref('https://example.com/about'));
    }

    public function test_the_url_is_the_sitemap_route_of_the_addon_on_the_app_url(): void
    {
        config()->set('pecotamic.sitemap.url', 'sitemap.xml');
        config()->set('app.url', 'https://www.example.test');

        $this->assertSame('https://www.example.test/sitemap.xml', app(PecotamicSitemapProvider::class)->url());
    }

    public function test_the_url_is_null_without_a_sitemap_route(): void
    {
        config()->set('pecotamic.sitemap.url', null);

        $this->assertNull(app(PecotamicSitemapProvider::class)->url());
    }

    public function test_the_current_site_is_restored(): void
    {
        Site::setCurrent('nl');

        $this->entries();

        $this->assertSame('nl', Site::current()->handle());
    }

    public function test_an_unset_current_site_follows_the_request_url_after_the_build(): void
    {
        $this->assertNull(CurrentSite::capture());

        app(SitemapUrlMapper::class)->forEachSite(fn () => []);

        $this->assertNull(CurrentSite::capture());
        $this->app->instance('request', Request::create('http://localhost/nl/about'));
        $this->assertSame('nl', Site::current()->handle());
    }

    public function test_the_current_site_is_restored_when_the_builder_throws(): void
    {
        $this->assertSame('en', Site::current()->handle());

        try {
            app(SitemapUrlMapper::class)->forEachSite(function () {
                if (Site::current()->handle() === 'nl') {
                    throw new RuntimeException('Builder failed.');
                }

                return [];
            });
            $this->fail('The builder exception must reach the caller.');
        } catch (RuntimeException $e) {
            $this->assertSame('Builder failed.', $e->getMessage());
        }

        $this->assertSame('en', Site::current()->handle());
    }

    /**
     * @return list<SitemapEntry>
     */
    private function entries(): array
    {
        return iterator_to_array(app(PecotamicSitemapProvider::class)->entries(), false);
    }
}
