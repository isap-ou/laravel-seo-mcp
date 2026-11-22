<?php

namespace Isapp\SeoMcp\Tests\Statamic\Unit;

use Illuminate\Foundation\Application;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Isapp\SeoMcp\Statamic\Contracts\SeoResolver;
use Isapp\SeoMcp\Statamic\Defaults\EmptySeoResolver;
use Isapp\SeoMcp\Statamic\StatamicDriver;
use Isapp\SeoMcp\Statamic\StatamicLocaleProvider;
use Isapp\SeoMcp\Tests\Fixtures\Statamic\SuffixLocaleResolver;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;
use Orchestra\Testbench\Attributes\DefineEnvironment;

class DriverActivationTest extends StatamicTestCase
{
    public function test_the_driver_binds_its_parts(): void
    {
        $this->assertTrue(StatamicDriver::isActive());
        $this->assertInstanceOf(StatamicLocaleProvider::class, app(LocaleProvider::class));
        $this->assertSame(['en', 'nl'], app(LocaleProvider::class)->locales());
        $this->assertInstanceOf(EmptySeoResolver::class, app(SeoResolver::class));
    }

    #[DefineEnvironment('bindProjectResolver')]
    public function test_a_project_binding_wins(): void
    {
        $this->assertInstanceOf(SuffixLocaleResolver::class, app(EntryLocaleResolver::class));
        $this->assertSame(['en', 'nl', 'de'], app(LocaleProvider::class)->locales());
    }

    /**
     * Bind the project resolver before the app boots, as a project service provider does in register().
     */
    protected function bindProjectResolver(Application $app): void
    {
        $app->bind(EntryLocaleResolver::class, SuffixLocaleResolver::class);
    }
}
