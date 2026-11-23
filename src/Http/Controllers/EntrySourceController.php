<?php

namespace Isapp\SeoMcp\Http\Controllers;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Statamic\StatamicDriver;
use Isapp\SeoMcp\Statamic\Support\EntryFinder;

/**
 * GET /seo-mcp/entry-source?type=&id=&locale=: the source of one Statamic entry in one locale, {ref, path, source}.
 *
 * Statamic rebuilds the source from the entry data with fileContents(). It is not the bytes of the file on disk. The
 * path is relative to the project base path. Without the Statamic driver the route gives 501. The controller resolves
 * EntryFinder only after the driver check: a project without Statamic loads no Statamic class.
 */
class EntrySourceController
{
    public function __invoke(Request $request, Container $container, LocaleProvider $locales): JsonResponse
    {
        // A site without Statamic has no entry source for any input: the 501 comes before the input check.
        if (! StatamicDriver::isActive()) {
            return new JsonResponse(['message' => 'The entry source needs Statamic 6, but the Statamic driver is not active on this site.'], 501);
        }

        $validated = $request->validate([
            'type' => ['required', 'string'],
            'id' => ['required', 'string'],
            'locale' => ['required', 'string', Rule::in($locales->locales())],
        ], ['locale.in' => 'The locale must be one of the site locales: '.implode(', ', $locales->locales()).'.']);

        $ref = new PageRef($validated['type'], $validated['id'], $validated['locale']);
        $finder = $container->make(EntryFinder::class);
        $entry = $finder->find($ref);

        if ($entry === null) {
            return new JsonResponse(['message' => "Page not found: {$ref->type}/{$ref->id}/{$ref->locale}"], 404);
        }

        return new JsonResponse([
            'ref' => $finder->ref($entry)->toArray(),
            // A file outside the base path keeps its absolute path.
            'path' => Str::chopStart((string) $entry->path(), base_path().DIRECTORY_SEPARATOR),
            'source' => $entry->fileContents(),
        ], options: JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
