<?php

namespace Isapp\SeoMcp\Tests\Statamic\Unit;

use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Isapp\SeoMcp\Statamic\Defaults\SiteEntryLocaleResolver;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;
use Statamic\Facades\Entry;

class SiteEntryLocaleResolverTest extends StatamicTestCase
{
    public function test_the_driver_binds_the_default(): void
    {
        $this->assertInstanceOf(SiteEntryLocaleResolver::class, app(EntryLocaleResolver::class));
    }

    public function test_locales_are_the_site_languages(): void
    {
        $this->assertSame(['en', 'nl'], app(EntryLocaleResolver::class)->locales());
    }

    public function test_locale_group_and_translations_come_from_the_origin(): void
    {
        $about = Entry::find('about');
        $aboutNl = Entry::find('about-nl');
        $resolver = app(EntryLocaleResolver::class);

        $this->assertSame('en', $resolver->locale($about));
        $this->assertSame('nl', $resolver->locale($aboutNl));
        $this->assertSame('about', $resolver->groupId($about));
        $this->assertSame('about', $resolver->groupId($aboutNl));
        $this->assertSame(['en'], array_keys(iterator_to_array($resolver->translations($aboutNl))));
        $this->assertSame(['nl'], array_keys(iterator_to_array($resolver->translations($about))));
        $this->assertSame('about', iterator_to_array($resolver->translations($aboutNl))['en']->id());
        $this->assertSame('about-nl', iterator_to_array($resolver->translations($about))['nl']->id());
    }

    public function test_an_entry_without_translations_has_none(): void
    {
        $resolver = app(EntryLocaleResolver::class);

        $this->assertSame([], iterator_to_array($resolver->translations(Entry::find('faq-page'))));
    }
}
