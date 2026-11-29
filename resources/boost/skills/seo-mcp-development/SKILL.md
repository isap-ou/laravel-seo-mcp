---
name: seo-mcp-development
description: "Use when working in a Laravel project that uses isapp/laravel-seo-mcp, the site connector of the SEO MCP Hub. Trigger when the request mentions the SEO MCP Hub, the site connector, SEO_MCP_TOKEN, the /seo-mcp contract API, or the SitemapProvider, ContentProvider, HtmlRenderer, LocaleProvider, PromptProvider, PageContent, SitemapEntry, RenderedHtml, Prompt, BlockRole, Market, assertMarketsConfig, assertAiVisibilityConfig or AssertsSeoMcpContracts names, or the seo-mcp.markets or seo-mcp.ai_visibility config. Also trigger for the Statamic 6 driver: EntryLocaleResolver, EntryContentExtractor, FieldtypeContentExtractor or SeoResolver. Tasks include implementing and binding the data contracts, building page content DTOs without a locale fallback, adapting the Statamic driver to a site, serving the project prompts, connecting the site to the hub, upgrading from 0.x and testing the contracts with the test kit."
---

# Laravel SEO MCP Development

## When to use this skill

`isapp/laravel-seo-mcp` is the site connector of the SEO MCP Hub. The hub has the MCP server and all SEO tools. The hub reads the site data of the project through the contract API of this package.

Use this skill when you do one of these:

- Implement or change `SitemapProvider`, `ContentProvider`, `HtmlRenderer`, `LocaleProvider` or `PromptProvider`.
- Bind these contracts in a service provider.
- Connect the site to the hub (`SEO_MCP_TOKEN`) or check the contract API.
- Write a contract test with the `AssertsSeoMcpContracts` trait.
- Change `config/seo-mcp.php`: locales, keyword markets, AI visibility data, prompts, roles or the Statamic render.
- Adapt the Statamic 6 driver to a site: bind an `EntryLocaleResolver`, an `EntryContentExtractor` or a `SeoResolver`.
- Upgrade a project from 0.x. Version 0.x had an MCP server, tools and commands in the package. Version 1.0 has none of them.
- Upgrade a project from 1.0 to 1.1: a custom `SitemapProvider` adds `url()`; the keyword markets go in `seo-mcp.markets`; the brand, the competitors and the AI visibility prompts go in `seo-mcp.ai_visibility`.
- Upgrade a project from 1.1 to 1.2: only the package update. Version 1.2 serves the IndexNow key file `/{key}.txt` (the key derives from `SEO_MCP_TOKEN`). Check that no web server rule answers `*.txt` from the disk before Laravel.
- Upgrade a project from 1.2 to 1.3: update the package first, then add the optional keys `profiles` and `description` to `seo-mcp.ai_visibility.brand`. Version 1.2 refuses an unknown key.

The full DTO reference is in `references/contracts.md`. Read it before you build a DTO.

## Install and configure

```bash
composer require isapp/laravel-seo-mcp:^1.3
php artisan vendor:publish --tag=seo-mcp-config
```

Set the site locales in `config/seo-mcp.php`. The default `LocaleProvider` reads them. The contract API and the `PageRef` validation accept only these locales. On a Statamic 6 site, the driver takes the locales from `EntryLocaleResolver` and does not read this key.

```php
'locales' => ['en', 'nl'],
```

The only `.env` key is `SEO_MCP_TOKEN`. The token comes from the "Site connector" item of the site page in the hub. Without it, the package registers no contract routes.

## Implement the contracts

The package gives the contracts. The project adapts to them. The package has no config for the data structure of your project. Put the project logic in your own implementation and bind it.

This is also true for the Statamic 6 driver. On a Statamic 6 site, the driver binds the contracts. A site with its own structure binds its own driver part. Read "Statamic 6 driver" below.

| Contract | Binding |
|---|---|
| `Isapp\SeoMcp\Sitemap\SitemapProvider` | The project binds it. |
| `Isapp\SeoMcp\Content\ContentProvider` | The project binds it. |
| `Isapp\SeoMcp\Html\HtmlRenderer` | The project binds it. |
| `Isapp\SeoMcp\Locale\LocaleProvider` | It is always bound. The default reads `seo-mcp.locales`. Bind your own class to take the site locales from another source. |

1. Create one class for each contract that the project binds, for example in `app/Seo`.
2. Return package DTOs only. The DTOs are `spatie/laravel-data` classes.
3. Bind each class in the `register()` method of a service provider.
4. Write a contract test with `AssertsSeoMcpContracts` (see "Verify with the test kit").

In the examples, `App\Models\Page` is an example project model. Its `title`, `summary`, `seo_title`, `body` and `slug` columns are JSON arrays with one key for each locale. Its `published_at` column is `null` for a draft.

### SitemapProvider

```php
<?php

namespace App\Seo;

use Isapp\SeoMcp\Sitemap\SitemapProvider;

class AppSitemapProvider implements SitemapProvider
{
    public function __construct(private SitemapBuilder $builder) {}

    public function entries(): iterable
    {
        // The sitemap.xml route uses the same builder.
        return $this->builder->entries();
    }

    public function url(): ?string
    {
        // The public URL of the sitemap file. The hub compares it with the sitemaps in Search Console.
        return url('sitemap.xml');
    }
}
```

The project builder yields `SitemapEntry` objects:

```php
use Isapp\SeoMcp\Page\Data\Alternate;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;

yield new SitemapEntry(
    url: 'https://example.com/en/about',
    lastModified: $page->updated_at?->toImmutable(),
    alternates: [new Alternate('nl', 'https://example.com/nl/over', new PageRef('page', (string) $page->id, 'nl'))],
    ref: new PageRef('page', (string) $page->id, 'en'),
);

// A URL that is not a page, for example a pagination URL, has no ref.
yield new SitemapEntry('https://example.com/en/blog?page=2', null);
```

### ContentProvider

```php
<?php

namespace App\Seo;

use App\Models\Page;
use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Content\Data\Block;
use Isapp\SeoMcp\Content\Data\BlockRole;
use Isapp\SeoMcp\Content\Data\PageContent;
use Isapp\SeoMcp\Content\Data\PageListItem;
use Isapp\SeoMcp\Content\Data\PageSeo;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;

class AppContentProvider implements ContentProvider
{
    public function find(PageRef $ref): ?PageContent
    {
        $page = $ref->type === 'page' ? Page::query()->find($ref->id) : null;

        if ($page === null) {
            return null;
        }

        $locale = $ref->locale;

        return new PageContent(
            ref: $ref,
            groupId: 'page-'.$page->id,
            url: $this->url($page, $locale),
            status: $this->status($page),
            publishedAt: $page->published_at?->toImmutable(),
            updatedAt: $page->updated_at?->toImmutable(),
            // No locale fallback: a missing translation is "".
            title: $page->title[$locale] ?? '',
            summary: $page->summary[$locale] ?? '',
            seo: new PageSeo(title: $page->seo_title[$locale] ?? ''),
            taxonomies: [],
            alternates: [],
            blocks: [
                new Block(
                    key: 'body-1',
                    position: 0,
                    type: 'rich_text',
                    role: BlockRole::forType('rich_text'),
                    visible: true,
                    heading: null,
                    text: strip_tags($page->body[$locale] ?? ''),
                    items: null,
                    fields: ['html' => $page->body[$locale] ?? ''],
                    media: [],
                ),
            ],
        );
    }

    public function list(?string $locale = null, ?string $type = null, ?PageStatus $status = null): iterable
    {
        if ($type !== null && $type !== 'page') {
            return;
        }

        foreach (Page::query()->cursor() as $page) {
            foreach (app(LocaleProvider::class)->locales() as $pageLocale) {
                $pageStatus = $this->status($page);

                if (($locale !== null && $pageLocale !== $locale) || ($status !== null && $pageStatus !== $status)) {
                    continue;
                }

                yield new PageListItem(
                    ref: new PageRef('page', (string) $page->id, $pageLocale),
                    groupId: 'page-'.$page->id,
                    url: $this->url($page, $pageLocale),
                    status: $pageStatus,
                    indexable: $pageStatus === PageStatus::Published,
                    publishedAt: $page->published_at?->toImmutable(),
                    updatedAt: $page->updated_at?->toImmutable(),
                    alternates: [],
                );
            }
        }
    }

    private function status(Page $page): PageStatus
    {
        return $page->published_at === null ? PageStatus::Draft : PageStatus::Published;
    }

    private function url(Page $page, string $locale): ?string
    {
        $slug = $page->slug[$locale] ?? null;

        return $slug === null ? null : url("{$locale}/{$slug}");
    }
}
```

### HtmlRenderer

```php
<?php

namespace App\Seo;

use App\Models\Page;
use Carbon\CarbonImmutable;
use Illuminate\Support\Traits\Localizable;
use Isapp\SeoMcp\Html\Data\RenderedHtml;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;

class AppHtmlRenderer implements HtmlRenderer
{
    use Localizable;

    public function renderPage(PageRef $ref): ?RenderedHtml
    {
        $page = $ref->type === 'page' ? Page::query()->find($ref->id) : null;
        $slug = $page?->slug[$ref->locale] ?? null;

        // This project renders only published pages.
        if ($page === null || $slug === null || $page->published_at === null) {
            return null;
        }

        // withLocale() restores the app locale after the render, also after an exception.
        return $this->withLocale($ref->locale, fn (): RenderedHtml => new RenderedHtml(
            ref: $ref,
            url: url("{$ref->locale}/{$slug}"),
            status: PageStatus::Published,
            statusCode: 200,
            renderedAt: CarbonImmutable::now(),
            html: view('pages.show', ['page' => $page])->render(),
        ));
    }

    public function renderUrl(string $url): ?RenderedHtml
    {
        // This project does not render listing or pagination URLs.
        return null;
    }
}
```

### Bind the contracts

```php
<?php

namespace App\Providers;

use App\Seo\AppContentProvider;
use App\Seo\AppHtmlRenderer;
use App\Seo\AppSitemapProvider;
use Illuminate\Support\ServiceProvider;
use Isapp\SeoMcp\Content\ContentProvider;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Sitemap\SitemapProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SitemapProvider::class, AppSitemapProvider::class);
        $this->app->bind(ContentProvider::class, AppContentProvider::class);
        $this->app->bind(HtmlRenderer::class, AppHtmlRenderer::class);
    }
}
```

A contract that is not bound makes only the hub tools that need it fail. The other hub tools continue to work.

The package binds the default `LocaleProvider` and `PromptProvider` after the app boots. The Statamic driver binds its parts at the same time. Thus a project binding from a service provider wins. Do not resolve `LocaleProvider` or a driver part in the `boot()` method of a service provider. Without a project binding, the container has no binding for them at that time. The validation of `PageRef` and of the contract API input also resolves `LocaleProvider`.

## Statamic 6 driver

The package has a driver for Statamic 6 in `src/Statamic`. Read the "Statamic 6" section of the package `README.md` for the full behaviour.

### Activation and bindings

- The driver activates by itself when `statamic/cms` 6 is installed and the Statamic service provider is loaded.
- After the app boots, the driver binds each part with `bindIf`. A project binding of the same contract wins.
- The driver binds `ContentProvider`, `HtmlRenderer` and `LocaleProvider`. It also binds the three driver contracts in `Isapp\SeoMcp\Statamic\Contracts`: `EntryLocaleResolver`, `EntryContentExtractor` and `SeoResolver`.
- The `LocaleProvider` of the driver returns `EntryLocaleResolver::locales()`. The driver does not read `seo-mcp.locales`.
- Without Statamic, the package loads no Statamic class.

### Pages and refs

- A page is an entry of a collection that has a route.
- `PageRef.type` is the collection handle. `PageRef.id` is the entry id. `PageRef.locale` comes from `EntryLocaleResolver::locale()`.
- `indexable` comes only from the sitemap. Without a bound `SitemapProvider`, no page is indexable.

### Adapt the driver

The driver has no config for the set handles, field handles or collection names of a site. Do not add such config. Bind a driver part in the project:

| Driver contract | Default | Bind your own when |
|---|---|---|
| `EntryLocaleResolver` | `SiteEntryLocaleResolver`: the locale is the language of the entry site. The translations are the root entry and its descendants. | The site keeps its locales in another way, for example one collection for each locale. |
| `EntryContentExtractor` | `FieldtypeContentExtractor`: blocks from the blueprint fields, by fieldtype class. `summary()` is `""`. No FAQ items. | The site has a summary field, FAQ sets or its own block structure. |
| `SeoResolver` | `EmptySeoResolver`: an empty `PageSeo`. | The site has SEO fields. |

To change the content, extend `FieldtypeContentExtractor` and override one method. The protected `raw()` method reads a top-level field with no locale fallback:

```php
<?php

namespace App\Seo;

use Isapp\SeoMcp\Statamic\Defaults\FieldtypeContentExtractor;
use Statamic\Entries\Entry;

class AppContentExtractor extends FieldtypeContentExtractor
{
    public function summary(Entry $entry): string
    {
        $field = $entry->blueprint()->field('excerpt');
        $value = $field === null ? null : $this->raw($entry, $field);

        return is_string($value) ? $value : '';
    }
}
```

Bind it in the `register()` method of a service provider:

```php
$this->app->bind(\Isapp\SeoMcp\Statamic\Contracts\EntryContentExtractor::class, \App\Seo\AppContentExtractor::class);
```

Rules for a driver part:

- **No fallback.** Read a localizable field with `$entry->get()`. Read a field that is not localizable with `$entry->value()`, because Statamic keeps it on the origin. Do not use augmentation for text.
- **The FAQ role needs items.** If `seo-mcp.roles` gives the `faq` role to a set type, `blocks()` must give its `items`. The default gives none. Then the page fails the `PageContent` check, and the hub tool `get-page-content` returns an error.

### Sitemap and render

- The driver supports `pecotamic/sitemap` and `mitydigital/sitemapamic`. When one of them is installed, the driver binds its adapter as `SitemapProvider`. With no addon or both addons, the project binds its own `SitemapProvider`.
- The adapters read the live data of the addon builder, not the cached `sitemap.xml` of the addon. The two can differ until the addon clears its cache.
- `StatamicHtmlRenderer` renders in the PHP process without the HTTP kernel. The `statamic.web` middleware does not run. Thus the static cache writes no page.
- Each render starts with new scoped instances. Bind a page accumulator (a JSON-LD collector, for example) with `$this->app->scoped()`, not `singleton()`. Put a singleton that keeps page state (for example the `artesaos/seotools` bindings) in `seo-mcp.statamic.render.forget_instances`. Without this, a render of many pages gives page N the state of page N-1.
- Drafts are not rendered. `renderPage()` returns `null` for a draft, scheduled or expired entry.

## Rules that break the analysis if you ignore them

- **No locale fallback.** A missing translated value is `""`. Never put the value of another locale in its place. The agent must see that the translation is missing.
- **One document is one page in one locale.** `PageContent` and `PageListItem` have one `ref` with one locale. `group_id` links the translations of one page.
- **`find()` returns the exact page.** The page must have the same type, id and locale as the requested ref. If not, the hub tool `get-page-content` returns an error.
- **One builder for the sitemap.** The `sitemap.xml` response and `SitemapProvider` must use the same builder. If not, the agent analyses a sitemap that crawlers do not get.
- **The sitemap has only published URLs.** Each `ref` in the sitemap must be a page with the `published` status in `ContentProvider::list()`.
- **`list()` is the editorial inventory.** It returns every page in any status. It has no pagination URLs.
- **Iterables can be generators.** A contract method can return an array or a generator. A generator can repeat keys. In your own code, read a result with `foreach` or `iterator_to_array($it, false)`. Do not use `collect($it)` or `iterator_to_array($it)` with keys. Repeated keys silently drop items.
- **Drafts do not use a public preview.** Do not render a draft through a public preview URL or a preview token. If the project has no safe way to render drafts, return `null` for them.
- **A render leaves no trace.** The renderer restores the app locale, the `app.locale` config, the current request and any per-request config.
- **No public cache.** The renderer must not write a rendered page to a public page cache.
- **`renderUrl()` gets only URLs on this site.** The package compares the scheme, host and port with `app.url`. It does this before it calls the renderer.

## Keyword markets

The keyword tools of the hub use the markets in `seo-mcp.markets`. The array key is the language. `countries` (ISO 3166-1 alpha-2, upper case) is required. The first country is the default. `google_ads_language`, `bing_countries`, `autocomplete_countries`, `dataforseo_countries`, `autocomplete_language` and `dataforseo_language_code` are optional overrides. Without markets, the hub uses its own markets. Check the config with `assertMarketsConfig()`.

```php
'markets' => [
    'nl' => ['countries' => ['BE', 'NL']],
],
```

## AI visibility

The AI visibility tools of the hub read `seo-mcp.ai_visibility`: `brand` (`names`, `domains` and, from 1.3, the optional `profiles` and `description`), `competitors` (a list with `names` and `domains` only) and `prompts` (`key => ['prompt', 'language', 'country']`). The hub sends the prompts to OpenAI and Perplexity and finds the brand in the answers. `profiles` are the official profile URLs of the brand: use the same URLs as the `sameAs` list of the home page Organization JSON-LD, because the hub `ai-readiness-check` compares them. `description` is one or two sentences (300 characters at most). Only the hub judge gets it, to tell the brand from another company with the same name. The engines never get the profiles or the description. An unknown key is an error. Check it with `assertAiVisibilityConfig()`. These buying questions are not the content prompts of `PromptProvider`.

## Prompts

The hub tool `get-prompt` reads the prompts of the project through `PromptProvider`.

- The default `DirectoryPromptProvider` reads each `*.md` file in `seo-mcp.prompts.path` (default `resources/seo-mcp/prompts`). The file name without `.md` is the prompt name. The first `# ` heading line is the description. The text is the full file content.
- To change a prompt at read time (for example, to add a content profile to each prompt), bind your own `Isapp\SeoMcp\Prompt\PromptProvider`. Inject `DirectoryPromptProvider` and change its results.
- `find()` returns `null` for an unknown name. Never build a file path from the name: the name comes from the hub.

## Connect the site to the hub

1. In the hub, the site manager creates the token in the "Site connector" item of the site page. The hub shows it one time.
2. Set `SEO_MCP_TOKEN` in the `.env` of each environment and deploy. Clear and build the config and route caches again.
3. In the hub, add each environment with its base URL. The `production` base URL must be on the site domain or a subdomain of it.
4. A staging site behind web server basic auth: give the user and the password in the hub environment form. The hub sends them in `Authorization`, and the token in `X-SeoMcp-Token`.

The contract API (all JSON, all with the `X-SeoMcp-Token` header):

| Method and path | Answer |
|---|---|
| `GET /seo-mcp/locales` | `{"locales": [...]}`. The hub uses it to check the connection. |
| `POST /seo-mcp/render` with `{"ref": {...}}` or `{"url": "..."}` | The `RenderedHtml` DTO with the HTML, or 404. |
| `GET /seo-mcp/prompts` | `{"prompts": [{"name", "description"}]}` |
| `GET /seo-mcp/prompts/{name}` | `{"name", "text"}`, or 404. |
| `POST /seo-mcp/render-batch` with `{"items": [...]}` (1–20 items) | `{"results": [{"status", "page"} or {"status", "message"}]}` in the order of the items. |
| `POST /seo-mcp/link-status` with `{"urls": [...]}` (1–100 URLs) | `{"results": [{"url", "status_code", "location", "message"}]}`: the app handles a GET of each URL, with no network request. |
| `GET /seo-mcp/sitemap?locale=&offset=&limit=` | `{"total", "offset", "limit", "entries"}` from `SitemapProvider`. |
| `GET /seo-mcp/pages?locale=&type=&status=&offset=&limit=` | `{"total", "offset", "limit", "pages"}` from `ContentProvider::list()`. |
| `GET /seo-mcp/page?type=&id=&locale=` | The `PageContent` DTO, or 404. |
| `GET /seo-mcp/entry-source?type=&id=&locale=` | `{"ref", "path", "source"}` of a Statamic entry, or 404. 501 without the Statamic driver. |
| `GET /seo-mcp/project` | `{"sitemap_url", "markets", "ai_visibility"}`: `SitemapProvider::url()`, `seo-mcp.markets` and `seo-mcp.ai_visibility`. |

Each answer has `X-SeoMcp-Protocol: 1.3` and `Cache-Control: no-store, private`. An answer to a request with the right token also has `X-SeoMcp-Client-Version`. The routes are not in the `web` group: no session and no CSRF. A rate limit (`seo-mcp.rate_limit`, default 300 per minute and client IP) also counts wrong tokens.

To check the API by hand:

```bash
curl -s -H "X-SeoMcp-Token: $SEO_MCP_TOKEN" https://example.com/seo-mcp/locales
```

## Verify with the test kit

Copy this test into the project and change the refs to pages in the test database:

```php
<?php

namespace Tests\Feature;

use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Testing\AssertsSeoMcpContracts;
use Tests\TestCase;

class SeoContractsTest extends TestCase
{
    use AssertsSeoMcpContracts;

    public function test_sitemap_contract(): void
    {
        $this->assertSitemapContract();
    }

    public function test_content_contract(): void
    {
        $this->assertContentContract(new PageRef('page', '17', 'en'));
    }

    public function test_no_locale_fallback(): void
    {
        // Page 17 has no Dutch translation.
        $ref = new PageRef('page', '17', 'nl');

        $this->assertNoLocaleFallback($ref, 'title');
        $this->assertNoLocaleFallback($ref, 'seo.title');
        $this->assertNoLocaleFallback($ref, 'blocks.0.fields.html');
    }

    public function test_render_leaves_no_trace(): void
    {
        // Page 18 is published in Dutch. The app locale in the test is "en".
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '18', 'nl'));
    }
}
```

- `assertSitemapContract()` fails when the sitemap is empty.
- `assertNoLocaleFallback()` takes a dot path into `PageContent::toArray()`. The path can point into `extra.*` and `blocks.N.fields.*`.
- `assertHtmlRenderLeavesNoTrace()` needs a ref in another locale than the app locale. A ref in the app locale fails the check.
- `assertSitemapContract()` also checks that `url()` is `null` or an absolute http(s) URL.
- `assertMarketsConfig()` checks `seo-mcp.markets`.
- `assertAiVisibilityConfig()` checks `seo-mcp.ai_visibility`.
- `assertPromptContract()` checks each listed prompt with `find()` and checks that an unknown name gives `null`.

Then run the tests:

```bash
vendor/bin/phpunit --filter=SeoContractsTest
```

## Common errors and their messages

The contract API gives these answers. The hub shows the message in the tool error.

| Status and message | Cause | Fix |
|---|---|---|
| 404 for every `/seo-mcp` path | `SEO_MCP_TOKEN` is empty, or the route cache is older than the token. | Set the token, then run `php artisan config:cache` and `php artisan route:cache` again. |
| 401 `The SEO MCP token is missing or wrong.` | The token in `.env` is not the token of the hub. A new token in the hub stops the old one. | Copy the current token from the hub and deploy. |
| 501 `HtmlRenderer is not bound. Bind an implementation in your service provider.` | The project has no `HtmlRenderer`. | Bind the class in a service provider. |
| 404 `HTML is not available for <type>/<id>/<locale>` | The renderer returned `null`. The Statamic driver returns `null` for a draft, scheduled or expired entry and for an entry with no URL. | Use a published page with a URL. |
| 422 `URL is not on this site: <url>` | `render` got a URL with another scheme, host or port than `app.url`. | Use a URL on this site, or check `APP_URL`. |
| 501 `SitemapProvider is not bound. Bind an implementation in your service provider.` | The project has no `SitemapProvider`. | Bind the class, or install a sitemap addon on a Statamic site. |
| 501 `ContentProvider is not bound. Bind an implementation in your service provider.` | The project has no `ContentProvider`. | Bind the class in a service provider. |
| 501 `The entry source needs Statamic 6, but the Statamic driver is not active on this site.` | `entry-source` on a site without Statamic. | None: the route is for Statamic sites only. |
| 500 `seo-mcp.markets is invalid: ...` | A market in `seo-mcp.markets` has no countries, a country in lower case or a bad override. | Fix the market. `assertMarketsConfig()` names it. |
| 500 `seo-mcp.ai_visibility is invalid: ...` | `seo-mcp.ai_visibility` has an unknown key (for example a 0.x sub-key), a part that is not an array, an empty prompt, a prompt key longer than 255 characters, a prompt longer than 10 000 characters, a country that is not ISO 3166-1 alpha-2 or a language label longer than 35 characters. | Fix the config. `assertAiVisibilityConfig()` names the place. |
| 422 `The selected ref.locale is invalid.` | The ref has a locale that is not a site locale from `LocaleProvider`. The comparison is exact: `NL` is not `nl`. | Use a site locale. |
| 500 `HtmlRenderer returned an invalid result: <messages>` | A `RenderedHtml` failed validation. | Fix the result. Read `references/contracts.md`. |
| 404 `Prompt not found: <name>` | `PromptProvider::find()` returned `null`. | Add the prompt file, or fix the name. |
| `Unknown role "<role>" for block type "<type>" (seo-mcp.roles)` | `BlockRole::forType()` read a role that does not exist. | Use a `BlockRole` case or its string value. |
