<?php

namespace Isapp\SeoMcp\Http\Controllers;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Http\Concerns\PagesResults;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;

/**
 * The pages of the project, from the ContentProvider.
 *
 * GET /seo-mcp/pages: the editorial inventory in any status, {total, offset, limit, pages}. Each item has "updated_at":
 * a caller finds the changed pages with it.
 * GET /seo-mcp/page?type=&id=&locale=: the content of one page, or 404. The ref is in the query, not in the path: an id
 * with "/" breaks a path segment on some web servers.
 */
class PageController
{
    use PagesResults;

    public function __construct(
        private Container $container,
        private LocaleProvider $locales,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['nullable', 'string', Rule::in($this->locales->locales())],
            'type' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(PageStatus::class)],
            ...$this->pagingRules(),
        ], $this->localeMessages());

        if (! $this->container->bound(ContentProvider::class)) {
            return $this->notBound();
        }

        $status = isset($validated['status']) ? PageStatus::from($validated['status']) : null;
        $window = $this->window(
            $this->container->make(ContentProvider::class)->list($validated['locale'] ?? null, $validated['type'] ?? null, $status),
            isset($validated['offset']) ? (int) $validated['offset'] : null,
            isset($validated['limit']) ? (int) $validated['limit'] : null,
        );
        $pages = [];

        try {
            foreach ($window['items'] as $page) {
                /** @var PageListItem $page */
                $item = $page->toArray();
                PageListItem::validate($item);
                $pages[] = $item;
            }
        } catch (ValidationException $e) {
            return $this->invalid($e);
        }

        return new JsonResponse([
            'total' => $window['total'],
            'offset' => $window['offset'],
            'limit' => $window['limit'],
            'pages' => $pages,
        ], options: JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string'],
            'id' => ['required', 'string'],
            'locale' => ['required', 'string', Rule::in($this->locales->locales())],
        ], $this->localeMessages());

        if (! $this->container->bound(ContentProvider::class)) {
            return $this->notBound();
        }

        $ref = new PageRef($validated['type'], $validated['id'], $validated['locale']);
        $page = $this->container->make(ContentProvider::class)->find($ref);

        if ($page === null) {
            return new JsonResponse(['message' => "Page not found: {$ref->type}/{$ref->id}/{$ref->locale}"], 404);
        }

        $found = $page->ref;

        if ($found->type !== $ref->type || $found->id !== $ref->id || $found->locale !== $ref->locale) {
            return new JsonResponse(['message' => "ContentProvider returned a different page: {$found->type}/{$found->id}/{$found->locale} for the request {$ref->type}/{$ref->id}/{$ref->locale}"], 500);
        }

        $content = $page->toArray();

        try {
            PageContent::validate($content);
        } catch (ValidationException $e) {
            return $this->invalid($e);
        }

        return new JsonResponse($content, options: JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * The error of a locale that is not a site locale lists the site locales: the hub does not know them.
     *
     * @return array<string, string>
     */
    private function localeMessages(): array
    {
        return ['locale.in' => 'The locale must be one of the site locales: '.implode(', ', $this->locales->locales()).'.'];
    }

    private function notBound(): JsonResponse
    {
        return new JsonResponse(['message' => 'ContentProvider is not bound. Bind an implementation in your service provider.'], 501);
    }

    private function invalid(ValidationException $e): JsonResponse
    {
        return new JsonResponse(['message' => 'ContentProvider returned an invalid page: '.implode(' ', Arr::flatten($e->errors()))], 500);
    }
}
