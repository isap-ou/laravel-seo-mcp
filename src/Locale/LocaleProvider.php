<?php

namespace Isapp\SeoMcp\Locale;

/**
 * The one source of the site locales.
 * The package always binds a default. A project can bind its own implementation.
 */
interface LocaleProvider
{
    /**
     * Get the site locales, for example ['en', 'nl'].
     *
     * @return list<string>
     */
    public function locales(): array;
}
