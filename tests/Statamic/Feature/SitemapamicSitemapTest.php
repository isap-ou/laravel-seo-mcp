<?php

namespace Isapp\SeoMcp\Tests\Statamic\Feature;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Statamic\Sitemap\SitemapamicSitemapProvider;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;
use MityDigital\Sitemapamic\Facades\Sitemapamic;
use MityDigital\Sitemapamic\Models\SitemapamicUrl;
use MityDigital\Sitemapamic\ServiceProvider as SitemapamicServiceProvider;
use MityDigital\Sitemapamic\Support\Content\UrlIterator;
use Statamic\Facades\Site;

class SitemapamicSitemapTest extends StatamicTestCase
{
    /**
     * Load the addon service provider, as Laravel package discovery does in a project.
     *
     * Version 4 needs it: the provider binds DynamicRoutes as a singleton.
     *
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            SitemapamicServiceProvider::class,
        ];
    }

    /**
     * Load the config file of the addon, as the addon service provider does in a project.
     *
     * The provider loads the file only when the Statamic addon manifest lists the addon.
     * The Testbench app has no composer/installed.json, so its manifest is empty.
     * Version 4 needs the config: it reads the field names in sitemapamic.mappings.
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $provider = (new \ReflectionClass(SitemapamicServiceProvider::class))->getFileName();
        $app['config']->set('sitemapamic', require \dirname((string) $provider, 2).'/config/sitemapamic.php');
    }

    public function test_sitemapamic_entries_with_alternates(): void
    {
        $this->includeCollections(['pages' => []]);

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
        $this->includeCollections(['pages' => ['changefreq' => 'yearly', 'priority' => 0.5]]);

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
        $this->includeCollections(['blog' => []]);

        $post = $this->entry('http://localhost/blog/first-post');

        $this->assertSame(['type' => 'blog', 'id' => 'first-post', 'locale' => 'en'], $post->ref->toArray());
        $this->assertSame([], $post->alternates);
        $this->assertNull($this->entry('http://localhost/blog/future-post'));
    }

    public function test_a_structured_collection_and_its_mounted_collection_get_refs(): void
    {
        $this->includeCollections(['docs' => [], 'releases' => []]);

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
        $this->includeCollections(['pages' => []]);
        Sitemapamic::addDynamicRoutes(fn () => [new SitemapamicUrl('http://localhost/extra', '2025-01-01T00:00:00+00:00')]);

        $urls = array_map(fn (SitemapEntry $entry) => $entry->url, $this->entries());

        $this->assertSame(1, count(array_keys($urls, 'http://localhost/extra', true)));
        $this->assertSame(array_values(array_unique($urls)), $urls);
        $this->assertNull($this->entry('http://localhost/extra')->ref);
    }

    public function test_a_url_without_a_last_modified_date_has_no_last_modified_date(): void
    {
        if (! $this->isVersion4()) {
            $this->markTestSkipped('Sitemapamic 3 always gives a lastmod value.');
        }

        Sitemapamic::addDynamicRoutes(fn () => [new SitemapamicUrl('http://localhost/undated')]);

        $this->assertNull($this->entry('http://localhost/undated')->lastModified);
    }

    public function test_a_url_without_the_alternates_property_has_no_alternates(): void
    {
        if ($this->isVersion4()) {
            $this->markTestSkipped('Sitemapamic 4 reads the alternates property of each dynamic URL.');
        }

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
        $this->includeCollections(['pages' => []]);
        Site::setCurrent('nl');

        $this->entries();

        $this->assertSame('nl', Site::current()->handle());
    }

    /**
     * Put only the entries of the given collections in the sitemap, in the config format of the installed addon.
     *
     * @param  array<string, array{changefreq?: string, priority?: float}>  $collections
     */
    private function includeCollections(array $collections): void
    {
        if ($this->isVersion4()) {
            config()->set('sitemapamic.collections', $collections);
            config()->set('sitemapamic.taxonomies', []);

            return;
        }

        config()->set('sitemapamic.defaults', array_map(fn (array $options) => [
            'include' => true,
            'frequency' => $options['changefreq'] ?? false,
            'priority' => isset($options['priority']) ? (string) $options['priority'] : false,
        ], $collections));
    }

    private function isVersion4(): bool
    {
        return class_exists(UrlIterator::class);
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
