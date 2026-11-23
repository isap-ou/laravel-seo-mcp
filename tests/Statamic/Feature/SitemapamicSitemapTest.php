<?php

namespace Isapp\SeoMcp\Tests\Statamic\Feature;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Statamic\Sitemap\SitemapamicSitemapProvider;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;
use MityDigital\Sitemapamic\Facades\Sitemapamic;
use MityDigital\Sitemapamic\Models\SitemapamicUrl;
use Statamic\Facades\Site;

class SitemapamicSitemapTest extends StatamicTestCase
{
    public function test_sitemapamic_entries_with_alternates(): void
    {
        config()->set('sitemapamic.defaults', ['pages' => ['include' => true, 'frequency' => false, 'priority' => false]]);

        $about = $this->entry('http://localhost/about');

        $this->assertSame(['type' => 'pages', 'id' => 'about', 'locale' => 'en'], $about->ref->toArray());
        $this->assertCount(1, $about->alternates);
        $this->assertSame('nl', $about->alternates[0]->locale);
        $this->assertSame('http://localhost/nl/about', $about->alternates[0]->url);
        $this->assertSame(['type' => 'pages', 'id' => 'about-nl', 'locale' => 'nl'], $about->alternates[0]->ref->toArray());
        $this->assertNull($about->changeFrequency);
        $this->assertNull($about->priority);
    }

    public function test_the_builder_values_map_to_the_entry(): void
    {
        config()->set('sitemapamic.defaults', ['pages' => ['include' => true, 'frequency' => 'yearly', 'priority' => '0.5']]);

        $aboutNl = $this->entry('http://localhost/nl/about');

        $this->assertSame(['type' => 'pages', 'id' => 'about-nl', 'locale' => 'nl'], $aboutNl->ref->toArray());
        $this->assertInstanceOf(CarbonImmutable::class, $aboutNl->lastModified);
        $this->assertSame('yearly', $aboutNl->changeFrequency);
        $this->assertSame(0.5, $aboutNl->priority);
        $this->assertSame('en', $aboutNl->alternates[0]->locale);
        $this->assertNull($this->entry('http://localhost/drafty'));
    }

    public function test_a_mounted_collection_entry_gets_a_ref(): void
    {
        config()->set('sitemapamic.defaults', ['blog' => ['include' => true, 'frequency' => false, 'priority' => false]]);

        $post = $this->entry('http://localhost/blog/first-post');

        $this->assertSame(['type' => 'blog', 'id' => 'first-post', 'locale' => 'en'], $post->ref->toArray());
        $this->assertSame([], $post->alternates);
        $this->assertNull($this->entry('http://localhost/blog/future-post'));
    }

    public function test_a_structured_collection_and_its_mounted_collection_get_refs(): void
    {
        config()->set('sitemapamic.defaults', [
            'docs' => ['include' => true, 'frequency' => false, 'priority' => false],
            'releases' => ['include' => true, 'frequency' => false, 'priority' => false],
        ]);

        $setup = $this->entry('http://localhost/guide/setup');
        $release = $this->entry('http://localhost/nl/gids/updates/v1');

        $this->assertSame(['type' => 'docs', 'id' => 'docs-setup', 'locale' => 'en'], $setup->ref->toArray());
        $this->assertSame('http://localhost/nl/gids/installatie', $setup->alternates[0]->url);
        $this->assertSame(['type' => 'docs', 'id' => 'docs-setup-nl', 'locale' => 'nl'], $setup->alternates[0]->ref->toArray());
        $this->assertSame(['type' => 'releases', 'id' => 'release-v1-nl', 'locale' => 'nl'], $release->ref->toArray());
        $this->assertSame(['type' => 'releases', 'id' => 'release-v1', 'locale' => 'en'], $release->alternates[0]->ref->toArray());
    }

    public function test_a_url_that_two_sites_give_occurs_one_time(): void
    {
        config()->set('sitemapamic.defaults', ['pages' => ['include' => true, 'frequency' => false, 'priority' => false]]);
        Sitemapamic::addDynamicRoutes(fn () => [new SitemapamicUrl('http://localhost/extra', '2025-01-01T00:00:00+00:00')]);

        $urls = array_map(fn (SitemapEntry $entry) => $entry->url, $this->entries());

        $this->assertSame(1, count(array_keys($urls, 'http://localhost/extra', true)));
        $this->assertSame(array_values(array_unique($urls)), $urls);
        $this->assertNull($this->entry('http://localhost/extra')->ref);
    }

    public function test_a_url_without_the_alternates_property_has_no_alternates(): void
    {
        // Sitemapamic before 3.5.0 has no alternates property on SitemapamicUrl.
        $url = new SitemapamicUrl('http://localhost/legacy', '2025-01-01T00:00:00+00:00');
        unset($url->alternates);
        Sitemapamic::addDynamicRoutes(fn () => [$url]);

        $legacy = $this->entry('http://localhost/legacy');

        $this->assertInstanceOf(SitemapEntry::class, $legacy);
        $this->assertSame([], $legacy->alternates);
    }

    public function test_the_url_is_the_sitemap_of_the_default_site(): void
    {
        $this->assertSame('http://localhost/sitemap.xml', app(SitemapamicSitemapProvider::class)->url());
    }

    public function test_the_current_site_is_restored(): void
    {
        config()->set('sitemapamic.defaults', ['pages' => ['include' => true, 'frequency' => false, 'priority' => false]]);
        Site::setCurrent('nl');

        $this->entries();

        $this->assertSame('nl', Site::current()->handle());
    }

    private function entry(string $url): ?SitemapEntry
    {
        return collect($this->entries())->firstWhere('url', $url);
    }

    /**
     * @return list<SitemapEntry>
     */
    private function entries(): array
    {
        return iterator_to_array(app(SitemapamicSitemapProvider::class)->entries(), false);
    }
}
