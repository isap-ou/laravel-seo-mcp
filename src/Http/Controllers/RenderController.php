<?php

namespace Isapp\SeoMcp\Http\Controllers;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Isapp\SeoMcp\Html\Data\RenderedHtml;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Support\SiteUrl;

/**
 * POST /seo-mcp/render: the HTML of one page (body {"ref": {...}}) or of one URL of this site (body {"url": "..."}).
 *
 * The response is the RenderedHtml DTO with the HTML. A page or URL without HTML gives 404.
 */
class RenderController
{
    public function __invoke(Request $request, Container $container, LocaleProvider $locales): JsonResponse
    {
        $validated = $request->validate([
            'ref' => ['required_without:url', 'nullable', 'array:type,id,locale', 'prohibits:url'],
            'ref.type' => ['required_with:ref', 'string'],
            'ref.id' => ['required_with:ref', 'string'],
            'ref.locale' => ['required_with:ref', 'string', Rule::in($locales->locales())],
            'url' => ['required_without:ref', 'nullable', 'string'],
        ]);

        if (! $container->bound(HtmlRenderer::class)) {
            return new JsonResponse(['message' => 'HtmlRenderer is not bound. Bind an implementation in your service provider.'], 501);
        }

        $renderer = $container->make(HtmlRenderer::class);

        if (isset($validated['ref'])) {
            $ref = new PageRef($validated['ref']['type'], $validated['ref']['id'], $validated['ref']['locale']);
            $target = "{$ref->type}/{$ref->id}/{$ref->locale}";
            $rendered = $renderer->renderPage($ref);
        } else {
            $url = SiteUrl::normalize($validated['url']);

            if ($url === null) {
                return new JsonResponse(['message' => "URL is not on this site: {$validated['url']}"], 422);
            }

            $target = $url;
            $rendered = $renderer->renderUrl($url);
        }

        if ($rendered === null) {
            return new JsonResponse(['message' => "HTML is not available for {$target}"], 404);
        }

        try {
            RenderedHtml::validate($rendered->toArray());
        } catch (ValidationException $e) {
            return new JsonResponse(['message' => 'HtmlRenderer returned an invalid result: '.implode(' ', Arr::flatten($e->errors()))], 500);
        }

        // A page can have bytes that are not UTF-8, for example an old Latin-1 text. JSON needs UTF-8: such bytes become
        // U+FFFD, so the answer is not an error 500.
        return new JsonResponse($rendered->toArray(), options: JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
