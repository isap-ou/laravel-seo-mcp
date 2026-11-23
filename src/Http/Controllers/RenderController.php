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
 * The response is the RenderedHtml DTO with the HTML. A page or URL without HTML gives 404.
 *
 * POST /seo-mcp/render-batch: 1 to 20 items of the same form (body {"items": [...]}). The answer is {"results": [...]}
 * in the order of the items: {"status": 200, "page": RenderedHtml} or {"status": 404|422|500, "message": "..."}.
 *
 * The JSON keeps "/" and Unicode letters as they are: a batch of pages stays small.
 */
class RenderController
{
    public function __construct(
        private Container $container,
        private LocaleProvider $locales,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ref' => ['required_without:url', 'nullable', 'array:type,id,locale', 'prohibits:url'],
            'ref.type' => ['required_with:ref', 'string'],
            'ref.id' => ['required_with:ref', 'string'],
            'ref.locale' => ['required_with:ref', 'string', Rule::in($this->locales->locales())],
            'url' => ['required_without:ref', 'nullable', 'string'],
        ]);

        if (! $this->container->bound(HtmlRenderer::class)) {
            return $this->notBound();
        }

        $ref = isset($validated['ref']) ? new PageRef($validated['ref']['type'], $validated['ref']['id'], $validated['ref']['locale']) : null;
        [$status, $body] = $this->render($this->container->make(HtmlRenderer::class), $ref, $validated['url'] ?? null);

        // A page can have bytes that are not UTF-8, for example an old Latin-1 text. JSON needs UTF-8: such bytes
        // become U+FFFD, so the answer is not an error 500.
        return new JsonResponse($body, $status, options: $this->jsonOptions());
    }

    public function batch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'items.*' => ['array'],
        ]);

        if (! $this->container->bound(HtmlRenderer::class)) {
            return $this->notBound();
        }

        $renderer = $this->container->make(HtmlRenderer::class);
        $results = [];

        foreach ($validated['items'] as $item) {
            $results[] = $this->batchItem($renderer, $item);
        }

        return new JsonResponse(['results' => $results], options: $this->jsonOptions());
    }

    /**
     * One item of render-batch. An item that breaks the rules of render gets the status 422 with the reason.
     *
     * @param  array<array-key, mixed>  $item
     * @return array<string, mixed>
     */
    private function batchItem(HtmlRenderer $renderer, array $item): array
    {
        $ref = $item['ref'] ?? null;
        $url = $item['url'] ?? null;

        if (($ref === null) === ($url === null)) {
            return ['status' => 422, 'message' => 'Give "ref" or "url", not both.'];
        }

        if ($ref !== null) {
            if (! \is_array($ref) || ! \is_string($ref['type'] ?? null) || ! \is_string($ref['id'] ?? null) || ! \is_string($ref['locale'] ?? null)) {
                return ['status' => 422, 'message' => 'The ref needs the strings "type", "id" and "locale".'];
            }

            if (! \in_array($ref['locale'], $this->locales->locales(), true)) {
                return ['status' => 422, 'message' => 'The locale must be one of the site locales: '.implode(', ', $this->locales->locales()).'.'];
            }

            $target = new PageRef($ref['type'], $ref['id'], $ref['locale']);
        } elseif (! \is_string($url)) {
            return ['status' => 422, 'message' => 'The url must be a string.'];
        } else {
            $target = $url;
        }

        // One page that cannot render must not stop the other items of the batch.
        try {
            [$status, $body] = $target instanceof PageRef ? $this->render($renderer, $target, null) : $this->render($renderer, null, $target);
        } catch (\Throwable $e) {
            // The message of an exception can name internal data, for example the SQL of a query. The log has it.
            report($e);

            return ['status' => 500, 'message' => 'HtmlRenderer failed ('.class_basename($e).'). See the log of the site.'];
        }

        if ($status !== 200) {
            return ['status' => $status, 'message' => $body['message']];
        }

        return ['status' => 200, 'page' => $body];
    }

    /**
     * Render one page or one URL, and check the result.
     *
     * @return array{0: int, 1: array<string, mixed>} The status and the body: the RenderedHtml array, or a message.
     */
    private function render(HtmlRenderer $renderer, ?PageRef $ref, ?string $url): array
    {
        if ($ref !== null) {
            $target = "{$ref->type}/{$ref->id}/{$ref->locale}";
            $rendered = $renderer->renderPage($ref);
        } else {
            $normalized = SiteUrl::normalize((string) $url);

            if ($normalized === null) {
                return [422, ['message' => "URL is not on this site: {$url}"]];
            }

            $target = $normalized;
            $rendered = $renderer->renderUrl($normalized);
        }

        if ($rendered === null) {
            return [404, ['message' => "HTML is not available for {$target}"]];
        }

        $page = $rendered->toArray();

        try {
            RenderedHtml::validate($page);
        } catch (ValidationException $e) {
            return [500, ['message' => 'HtmlRenderer returned an invalid result: '.implode(' ', Arr::flatten($e->errors()))]];
        }

        return [200, $page];
    }

    /**
     * A byte that is not UTF-8 becomes U+FFFD. "/" and Unicode letters stay as they are, so the JSON of the HTML stays
     * close to the size of the page.
     */
    private function jsonOptions(): int
    {
        return JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
    }

    private function notBound(): JsonResponse
    {
        return new JsonResponse(['message' => 'HtmlRenderer is not bound. Bind an implementation in your service provider.'], 501);
    }
}
