<?php

namespace Isapp\SeoMcp\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Isapp\SeoMcp\Locale\LocaleProvider;

/**
 * GET /seo-mcp/locales: the site locales. The hub also calls it to check the connection.
 */
class LocalesController
{
    public function __invoke(LocaleProvider $locales): JsonResponse
    {
        return new JsonResponse(['locales' => $locales->locales()]);
    }
}
