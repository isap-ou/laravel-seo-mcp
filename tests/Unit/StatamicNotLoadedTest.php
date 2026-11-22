<?php

namespace Isapp\SeoMcp\Tests\Unit;

use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Locale\ConfigLocaleProvider;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Statamic\StatamicDriver;
use Isapp\SeoMcp\Tests\TestCase;

class StatamicNotLoadedTest extends TestCase
{
    public function test_the_driver_stays_off_without_the_statamic_provider(): void
    {
        $this->assertFalse(StatamicDriver::isActive());
        $this->assertInstanceOf(ConfigLocaleProvider::class, app(LocaleProvider::class));
        $this->assertFalse(app()->bound(ContentProvider::class));
    }
}
