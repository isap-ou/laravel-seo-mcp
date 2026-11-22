<?php

namespace Isapp\SeoMcp\Locale;

/**
 * The default LocaleProvider. It reads the site locales from "seo-mcp.locales".
 */
class ConfigLocaleProvider implements LocaleProvider
{
    public function locales(): array
    {
        return array_values(config('seo-mcp.locales'));
    }
}
