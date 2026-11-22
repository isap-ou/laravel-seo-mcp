<?php

namespace Isapp\SeoMcp\Tests\Unit\Locale;

use Illuminate\Validation\ValidationException;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Tests\TestCase;

class ConfigLocaleProviderTest extends TestCase
{
    public function test_default_reads_the_config(): void
    {
        config()->set('seo-mcp.locales', ['en', 'nl']);

        $this->assertSame(['en', 'nl'], app(LocaleProvider::class)->locales());
    }

    public function test_a_project_binding_replaces_the_default(): void
    {
        $this->app->bind(LocaleProvider::class, fn () => new class implements LocaleProvider
        {
            public function locales(): array
            {
                return ['uk', 'ru'];
            }
        });

        $this->assertSame(
            ['type' => 'page', 'id' => '1', 'locale' => 'ru'],
            PageRef::validate(['type' => 'page', 'id' => '1', 'locale' => 'ru']),
        );

        $this->expectException(ValidationException::class);
        PageRef::validate(['type' => 'page', 'id' => '1', 'locale' => 'en']);
    }
}
