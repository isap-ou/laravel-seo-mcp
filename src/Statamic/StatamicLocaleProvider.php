<?php

namespace Isapp\SeoMcp\Statamic;

use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;

/**
 * The LocaleProvider of the Statamic driver. It reads the locales from the bound EntryLocaleResolver.
 */
class StatamicLocaleProvider implements LocaleProvider
{
    public function locales(): array
    {
        return app(EntryLocaleResolver::class)->locales();
    }
}
