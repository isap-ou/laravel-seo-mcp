<?php

namespace Isapp\SeoMcp\Testing;

use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Isapp\SeoMcp\AiVisibility\ConfigAiVisibility;
use Isapp\SeoMcp\AiVisibility\Data\AiVisibilityProfile;
use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Html\Data\RenderedHtml;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Market\ConfigMarkets;
use Isapp\SeoMcp\Market\Data\Market;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Prompt\Data\Prompt;
use Isapp\SeoMcp\Prompt\Data\PromptSummary;
use Isapp\SeoMcp\Prompt\PromptProvider;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Support\SiteUrl;
use PHPUnit\Framework\Assert;
use Spatie\LaravelData\Data;

/**
 * Contract checks for the project implementations of SitemapProvider, ContentProvider, HtmlRenderer and PromptProvider,
 * and for the config "seo-mcp.markets" and "seo-mcp.ai_visibility".
 * Use this trait in a project PHPUnit test case. Each method resolves the bound implementation from the container.
 */
trait AssertsSeoMcpContracts
{
    /**
     * Check the bound SitemapProvider.
     * The sitemap must have one or more entries. Each entry must be a valid SitemapEntry. Each URL must occur one time only.
     * Each entry ref that is not null must be a published page in ContentProvider::list().
     * url() must return null or an absolute http(s) URL.
     */
    public function assertSitemapContract(): void
    {
        $sitemapUrl = app(SitemapProvider::class)->url();

        if ($sitemapUrl !== null) {
            Assert::assertTrue(SiteUrl::isAbsoluteHttp($sitemapUrl), "SitemapProvider::url() returned \"{$sitemapUrl}\". Return an absolute http(s) URL or null.");
        }

        $statuses = [];

        foreach (app(ContentProvider::class)->list() as $item) {
            Assert::assertInstanceOf(PageListItem::class, $item, 'ContentProvider::list() must return only PageListItem objects.');
            $statuses[$this->seoMcpRefKey($item->ref)] = $item->status->value;
        }

        $entries = iterator_to_array(app(SitemapProvider::class)->entries(), false);

        Assert::assertNotEmpty($entries, 'SitemapProvider::entries() returned no entries.');

        $urls = [];

        foreach ($entries as $index => $entry) {
            Assert::assertInstanceOf(SitemapEntry::class, $entry, "Sitemap entry {$index} is not a SitemapEntry.");
            $this->assertSeoMcpDataIsValid(SitemapEntry::class, $entry, "Sitemap entry {$entry->url}");

            Assert::assertArrayNotHasKey($entry->url, $urls, "The sitemap has the URL {$entry->url} more than one time.");
            $urls[$entry->url] = true;

            if ($entry->ref === null) {
                continue;
            }

            $key = $this->seoMcpRefKey($entry->ref);

            Assert::assertArrayHasKey($key, $statuses, "The sitemap URL {$entry->url} has the ref {$key}. ContentProvider::list() has no page with this ref.");
            Assert::assertSame('published', $statuses[$key], "The sitemap URL {$entry->url} has the ref {$key}. The status of this page is \"{$statuses[$key]}\", not \"published\".");
        }
    }

    /**
     * Check the page that the bound ContentProvider finds for the ref.
     * The page must have the same ref, pass PageContent validation and have the keys of the content shape.
     */
    public function assertContentContract(PageRef $ref): void
    {
        $key = $this->seoMcpRefKey($ref);
        $content = app(ContentProvider::class)->find($ref);

        Assert::assertInstanceOf(PageContent::class, $content, "ContentProvider::find() returned no page for {$key}.");
        Assert::assertSame($ref->toArray(), $content->ref->toArray(), "ContentProvider::find() returned a page with another ref for {$key}.");

        $this->assertSeoMcpDataIsValid(PageContent::class, $content, "The page {$key}");

        Assert::assertEqualsCanonicalizing(
            ['ref', 'group_id', 'url', 'status', 'published_at', 'updated_at', 'title', 'summary', 'seo', 'taxonomies', 'alternates', 'blocks', 'extra'],
            array_keys($content->toArray()),
            "The page {$key} does not have the keys of the content shape.",
        );
    }

    /**
     * Check that a page in a locale without a translation has no value from another locale.
     * The field is a dot path into PageContent::toArray(), for example "title", "summary" or "seo.title".
     * The path can also point into "extra.*" or "blocks.N.fields.*", for example "extra.subtitle" or "blocks.0.fields.title".
     * The value must be "".
     */
    public function assertNoLocaleFallback(PageRef $refWithMissingTranslation, string $field): void
    {
        $key = $this->seoMcpRefKey($refWithMissingTranslation);
        $content = app(ContentProvider::class)->find($refWithMissingTranslation);

        Assert::assertInstanceOf(PageContent::class, $content, "ContentProvider::find() returned no page for {$key}.");

        // The "extra" and "blocks.*.fields" values are objects in toArray(). data_get() reads arrays and objects.
        // The sentinel is a new object. No field value can be the same object.
        $missing = new \stdClass;
        $value = data_get($content->toArray(), $field, $missing);

        Assert::assertNotSame($missing, $value, "The page {$key} has no field \"{$field}\".");
        Assert::assertSame('', $value, "The field \"{$field}\" of the page {$key} must be \"\". The contract has no locale fallback.");
    }

    /**
     * Render the page with the bound HtmlRenderer and check that the render leaves no trace.
     * The app locale, the "app.locale" config, the current request and the current URL must not change.
     * The render must return HTML with the status code 200.
     * The ref locale must not be the app locale. Otherwise a render that sets the ref locale and does not restore it passes.
     */
    public function assertHtmlRenderLeavesNoTrace(PageRef $ref): void
    {
        $key = $this->seoMcpRefKey($ref);
        $appLocale = app()->getLocale();

        Assert::assertNotSame(
            $appLocale,
            $ref->locale,
            "The ref {$key} has the app locale. Use a ref in another locale than the app locale \"{$appLocale}\", so that the check can find a locale that the render does not restore.",
        );

        // Keep a reference to the request, so that PHP cannot give its object id to a new request.
        $request = request();
        $before = $this->seoMcpRenderState();

        $rendered = app(HtmlRenderer::class)->renderPage($ref);

        Assert::assertSame($before, $this->seoMcpRenderState(), "HtmlRenderer::renderPage() for {$key} did not restore the app state.");
        Assert::assertSame($request, request(), "HtmlRenderer::renderPage() for {$key} did not restore the current request.");

        Assert::assertInstanceOf(RenderedHtml::class, $rendered, "HtmlRenderer::renderPage() returned no HTML for {$key}.");
        $this->assertSeoMcpDataIsValid(RenderedHtml::class, $rendered, "The render of {$key}");
        Assert::assertSame(200, $rendered->statusCode, "HtmlRenderer::renderPage() for {$key} returned the status code {$rendered->statusCode}, not 200.");
    }

    /**
     * Check the bound PromptProvider.
     * Each list item must be a valid PromptSummary with a name that occurs one time only.
     * find() must return a valid Prompt with the same name and a text for each listed name, and null for an unknown name.
     */
    public function assertPromptContract(): void
    {
        $provider = app(PromptProvider::class);
        $names = [];

        foreach ($provider->list() as $index => $summary) {
            Assert::assertInstanceOf(PromptSummary::class, $summary, "Prompt list item {$index} is not a PromptSummary.");
            $this->assertSeoMcpDataIsValid(PromptSummary::class, $summary, "Prompt list item {$summary->name}");

            Assert::assertArrayNotHasKey($summary->name, $names, "The prompt list has the name \"{$summary->name}\" more than one time.");
            $names[$summary->name] = true;

            $prompt = $provider->find($summary->name);

            Assert::assertInstanceOf(Prompt::class, $prompt, "PromptProvider::find() returned no prompt for the listed name \"{$summary->name}\".");
            $this->assertSeoMcpDataIsValid(Prompt::class, $prompt, "The prompt {$summary->name}");
            Assert::assertSame($summary->name, $prompt->name, "PromptProvider::find(\"{$summary->name}\") returned the prompt \"{$prompt->name}\".");
            Assert::assertNotSame('', trim($prompt->text), "The prompt \"{$summary->name}\" has no text.");
        }

        Assert::assertNull($provider->find('seo-mcp-unknown-prompt-'.bin2hex(random_bytes(4))), 'PromptProvider::find() must return null for an unknown name.');
    }

    /**
     * Check "seo-mcp.markets": each market has the language as the key, one or more countries and valid overrides.
     * An empty config passes: the hub then uses its own markets.
     */
    public function assertMarketsConfig(): void
    {
        try {
            $markets = app(ConfigMarkets::class)->markets();
        } catch (ValidationException $e) {
            Assert::fail('seo-mcp.markets is not valid: '.implode(' ', Arr::flatten($e->errors())));
        }

        Assert::assertContainsOnlyInstancesOf(Market::class, $markets);
    }

    /**
     * Check "seo-mcp.ai_visibility": the brand, the competitors and the prompts, with no unknown key. A prompt needs a
     * text, and a country is an ISO 3166-1 alpha-2 code. An empty config passes: then the site has no AI visibility.
     */
    public function assertAiVisibilityConfig(): void
    {
        try {
            $profile = app(ConfigAiVisibility::class)->profile();
        } catch (ValidationException $e) {
            Assert::fail('seo-mcp.ai_visibility is not valid: '.implode(' ', Arr::flatten($e->errors())));
        }

        Assert::assertInstanceOf(AiVisibilityProfile::class, $profile);
    }

    /**
     * @return array{locale: string, app_locale_config: mixed, request: int, url: string}
     */
    private function seoMcpRenderState(): array
    {
        return [
            'locale' => app()->getLocale(),
            'app_locale_config' => config('app.locale'),
            'request' => spl_object_id(request()),
            'url' => url()->current(),
        ];
    }

    /**
     * @param  class-string<Data>  $dataClass
     */
    private function assertSeoMcpDataIsValid(string $dataClass, Data $data, string $subject): void
    {
        try {
            $dataClass::validate($data->toArray());
        } catch (ValidationException $e) {
            Assert::fail("{$subject} is not valid: ".implode(' ', Arr::flatten($e->errors())));
        }
    }

    private function seoMcpRefKey(PageRef $ref): string
    {
        return "{$ref->type}/{$ref->id}/{$ref->locale}";
    }
}
