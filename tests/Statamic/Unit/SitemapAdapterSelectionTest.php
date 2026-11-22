<?php

namespace Isapp\SeoMcp\Tests\Statamic\Unit;

use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Statamic\Sitemap\PecotamicSitemapProvider;
use Isapp\SeoMcp\Statamic\Sitemap\SitemapamicSitemapProvider;
use Isapp\SeoMcp\Statamic\StatamicDriver;
use Isapp\SeoMcp\Tests\Fixtures\Sitemap\FakeSitemapProvider;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;
use MityDigital\Sitemapamic\Support\Sitemapamic;
use Pecotamic\Sitemap\Generator;

class SitemapAdapterSelectionTest extends StatamicTestCase
{
    public function test_adapter_selection(): void
    {
        $this->assertSame(PecotamicSitemapProvider::class, $this->driver([Generator::class])::adapter());
        $this->assertSame(SitemapamicSitemapProvider::class, $this->driver([Sitemapamic::class])::adapter());
        $this->assertNull($this->driver([Generator::class, Sitemapamic::class])::adapter());
        $this->assertNull($this->driver([])::adapter());
    }

    public function test_the_driver_binds_no_adapter_when_both_addons_are_installed(): void
    {
        $this->assertTrue(class_exists(Generator::class));
        $this->assertTrue(class_exists(Sitemapamic::class));
        $this->assertFalse($this->app->bound(SitemapProvider::class));
    }

    public function test_the_driver_binds_the_adapter_of_the_one_installed_addon(): void
    {
        $this->driver([Sitemapamic::class])::register($this->app);

        $this->assertInstanceOf(SitemapamicSitemapProvider::class, app(SitemapProvider::class));
    }

    public function test_a_project_sitemap_provider_wins(): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([]));

        $this->driver([Generator::class])::register($this->app);

        $this->assertInstanceOf(FakeSitemapProvider::class, app(SitemapProvider::class));
    }

    /**
     * Get a driver class that sees only the given classes as installed.
     *
     * @param  list<string>  $installed
     * @return class-string<StatamicDriver>
     */
    private function driver(array $installed): string
    {
        $driver = new class extends StatamicDriver
        {
            /** @var list<string> */
            public static array $installed = [];

            public static function adapter(): ?string
            {
                return self::sitemapAdapter();
            }

            protected static function classExists(string $class): bool
            {
                return \in_array($class, self::$installed, true);
            }
        };

        $driver::$installed = $installed;

        return $driver::class;
    }
}
