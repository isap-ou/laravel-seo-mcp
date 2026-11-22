<?php

namespace Isapp\SeoMcp\Statamic;

use Composer\InstalledVersions;
use Illuminate\Foundation\Application;
use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Statamic\Contracts\EntryContentExtractor;
use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Isapp\SeoMcp\Statamic\Contracts\SeoResolver;
use Isapp\SeoMcp\Statamic\Defaults\EmptySeoResolver;
use Isapp\SeoMcp\Statamic\Defaults\FieldtypeContentExtractor;
use Isapp\SeoMcp\Statamic\Defaults\SiteEntryLocaleResolver;
use Isapp\SeoMcp\Statamic\Sitemap\PecotamicSitemapProvider;
use Isapp\SeoMcp\Statamic\Sitemap\SitemapamicSitemapProvider;
use MityDigital\Sitemapamic\Support\Sitemapamic;
use Pecotamic\Sitemap\Generator;
use Statamic\Providers\StatamicServiceProvider;
use Statamic\Statamic;

/**
 * Turns on the Statamic 6 driver.
 *
 * The driver binds its parts with bindIf. A project binding of the same contract wins.
 * Without Statamic, the driver loads no Statamic class.
 * The class is not final, so that a test can change which addon classes count as installed.
 */
class StatamicDriver
{
    /**
     * The container key of the flag that register() sets.
     *
     * The flag is on the container, not in static state. A new application starts with the driver off.
     * Laravel Octane clones the application for each request. The clone keeps the flag.
     */
    private const ACTIVE_FLAG = 'seo-mcp.statamic.active';

    /**
     * The sitemap adapter for each sitemap addon, keyed by a class of the addon.
     */
    private const SITEMAP_ADAPTERS = [
        Generator::class => PecotamicSitemapProvider::class,
        Sitemapamic::class => SitemapamicSitemapProvider::class,
    ];

    /**
     * Check that Statamic 6 is installed and that its service provider is loaded.
     */
    public static function shouldActivate(Application $app): bool
    {
        if (! class_exists(Statamic::class)) {
            return false;
        }

        if ($app->getProvider(StatamicServiceProvider::class) === null) {
            return false;
        }

        return str_starts_with(self::statamicVersion(), '6.');
    }

    /**
     * Check that the driver registered on the current application.
     */
    public static function isActive(): bool
    {
        return app()->bound(self::ACTIVE_FLAG);
    }

    /**
     * Bind the driver parts. Each binding uses bindIf, so a project binding wins.
     */
    public static function register(Application $app): void
    {
        $app->bindIf(EntryLocaleResolver::class, SiteEntryLocaleResolver::class);
        $app->bindIf(EntryContentExtractor::class, FieldtypeContentExtractor::class);
        $app->bindIf(SeoResolver::class, EmptySeoResolver::class);
        $app->bindIf(LocaleProvider::class, StatamicLocaleProvider::class);
        $app->bindIf(ContentProvider::class, StatamicContentProvider::class);
        $app->bindIf(HtmlRenderer::class, StatamicHtmlRenderer::class);

        $sitemapAdapter = static::sitemapAdapter();

        if ($sitemapAdapter !== null) {
            $app->bindIf(SitemapProvider::class, $sitemapAdapter);
        }

        $app->instance(self::ACTIVE_FLAG, true);
    }

    /**
     * Get the sitemap adapter of the installed sitemap addon.
     *
     * With no sitemap addon or with both addons, the result is null. Then the driver binds no SitemapProvider.
     * The project binds its own SitemapProvider.
     *
     * @return class-string<SitemapProvider>|null
     */
    protected static function sitemapAdapter(): ?string
    {
        $adapters = array_filter(
            self::SITEMAP_ADAPTERS,
            fn (string $addonClass) => static::classExists($addonClass),
            ARRAY_FILTER_USE_KEY,
        );

        return \count($adapters) === 1 ? reset($adapters) : null;
    }

    /**
     * Check that a class exists. A test overrides this method to change which addons count as installed.
     */
    protected static function classExists(string $class): bool
    {
        return class_exists($class);
    }

    /**
     * Get the installed version of statamic/cms, for example "6.40.0.0".
     *
     * This reads the Composer runtime data, not Statamic::version().
     * Statamic::version() reads composer.lock in the base path of the app.
     * It throws an exception when that file is missing, for example in testbench or in a deploy without the lock file.
     */
    private static function statamicVersion(): string
    {
        if (! InstalledVersions::isInstalled('statamic/cms')) {
            return '';
        }

        return (string) InstalledVersions::getVersion('statamic/cms');
    }
}
