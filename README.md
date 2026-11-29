# Laravel SEO MCP

[![Tests](https://github.com/isap-ou/laravel-seo-mcp/actions/workflows/run-tests.yml/badge.svg)](https://github.com/isap-ou/laravel-seo-mcp/actions/workflows/run-tests.yml)
[![PHPStan](https://github.com/isap-ou/laravel-seo-mcp/actions/workflows/phpstan.yml/badge.svg)](https://github.com/isap-ou/laravel-seo-mcp/actions/workflows/phpstan.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md)

This package is the site connector of the SEO MCP Hub (`seo.isap.dev`).
The hub has the MCP server and all SEO tools. The hub reads the site data of your project through this package.

The package gives your Laravel project:

- Data contracts for the sitemap, the page content, the rendered HTML, the locales and the prompts of the site.
- A read-only contract API at `/seo-mcp`. The hub calls it over HTTPS with a token.
- A Statamic 6 driver. On a Statamic 6 site, the driver binds the contracts by itself. See [Statamic 6](#statamic-6).
- A contract test kit. Your tests check your own implementations with it. See [Testing your implementation](#testing-your-implementation).

The package has no MCP server, no tools and no API keys of external services. Version 0.x had them. See [Upgrade from 0.x](#upgrade-from-0x).

## Requirements

- PHP 8.2 or higher.
- Laravel 12 (from 12.41.1) or Laravel 13.
- For the Statamic driver only: Statamic 6 (`statamic/cms` 6.x). The package does not require Statamic.
- The site must be on the public internet over HTTPS. The hub cannot call a developer machine. Use a tunnel or a staging server.

## Installation

The package is in a private GitHub repository. It is not on Packagist.
Composer reads it as a VCS repository.

1. Add the repository to the `composer.json` of the project:

    ```json
    {
        "repositories": [
            {
                "type": "vcs",
                "url": "https://github.com/isap-ou/laravel-seo-mcp"
            }
        ]
    }
    ```

2. Give Composer a GitHub token that can read the repository. Use a fine-grained token with read access to the contents of `isap-ou/laravel-seo-mcp`:

    ```bash
    composer config --global github-oauth.github.com <token>
    ```

    On a server or in CI, set the token in the `COMPOSER_AUTH` environment variable or in an `auth.json` file that is not in git.

3. Install the package:

    ```bash
    composer require isapp/laravel-seo-mcp:^1.3
    ```

The versions are the git tags (`v1.0.0`). Read [CHANGELOG.md](CHANGELOG.md) before you update.

Laravel package discovery registers `Isapp\SeoMcp\SeoMcpServiceProvider`.

## Connect the site to the hub

1. In the hub, open the site page. In the "Site connector" item, create the token. The hub shows the token one time.
2. Add the token to the `.env` file of each environment of the project:

    ```dotenv
    SEO_MCP_TOKEN=<the token from the hub>
    ```

3. Deploy. If the project caches the config or the routes, clear and build the caches again.
4. In the hub, add each environment: a name (for example `production` or `staging`) and its base URL. The base URL of `production` must be on the site domain or on a subdomain of it.
5. A staging site behind web server basic auth: give the basic auth user and password in the environment form of the hub. The hub sends them in the `Authorization` header and the token in its own header.
6. The hub checks the connection with `GET /seo-mcp/locales`. The "Site connector" item shows the result.

A new token in the hub keeps the old token by default: the hub sends the old token until every environment accepts the new one. Update `SEO_MCP_TOKEN` and deploy. When the old token leaked, the hub can stop it at once.

## Configuration

To change a default, publish the config file to `config/seo-mcp.php`:

```bash
php artisan vendor:publish --tag=seo-mcp-config
```

| Env key | Config key | Use |
|---|---|---|
| `SEO_MCP_TOKEN` | `seo-mcp.token` | The token from the hub. Without a token, the package registers no contract routes. |
| `SEO_MCP_RATE_LIMIT` | `seo-mcp.rate_limit` | The largest number of contract API requests in one minute from one client IP. Default: `300`. The limit also counts requests with a wrong token. |
| | `seo-mcp.ai_visibility` | The brand, the competitors and the prompts of the AI visibility tools of the hub. See [AI visibility](#ai-visibility). |
| | `seo-mcp.markets` | The keyword markets of the site. See [Keyword markets](#keyword-markets). Default: `[]` (the hub uses its own markets). |
| | `seo-mcp.locales` | The site locales for the default `ConfigLocaleProvider`. Default: `['en']`. The Statamic driver reads the Statamic sites instead. |
| | `seo-mcp.prompts.path` | The directory of the prompt files for the default `DirectoryPromptProvider`. Default: `resources/seo-mcp/prompts`. |
| | `seo-mcp.roles` | The role of each project block type. See [The `roles` map](#the-roles-map). |
| | `seo-mcp.statamic.render.forget_instances` | The singletons that the Statamic render resets. See [HTML render](#html-render). |

## The contract API

The routes are read-only. They are not in the `web` middleware group, so they have no session and no CSRF check.
Each request must have the header `X-SeoMcp-Token` with the token of `seo-mcp.token`. A missing or wrong token gets 401.

| Method and path | Body | Answer |
|---|---|---|
| `GET /seo-mcp/locales` | | `{"locales": ["en", "nl"]}` from `LocaleProvider` |
| `POST /seo-mcp/render` | `{"ref": {"type": "page", "id": "17", "locale": "en"}}` or `{"url": "https://example.com/en/about"}` | The `RenderedHtml` DTO with the HTML. 404 when the renderer returns `null`. |
| `GET /seo-mcp/prompts` | | `{"prompts": [{"name": "article", "description": "Article prompt"}]}` from `PromptProvider` |
| `GET /seo-mcp/prompts/{name}` | | `{"name": "article", "text": "..."}`. 404 for an unknown name. |
| `POST /seo-mcp/render-batch` | `{"items": [{"ref": {...}} or {"url": "..."}, ...]}`, 1 to 20 items | `{"results": [...]}` in the order of the items: `{"status": 200, "page": RenderedHtml}` or `{"status": 404\|422\|500, "message": "..."}`. |
| `POST /seo-mcp/link-status` | `{"urls": ["https://example.com/en/about", ...]}`, 1 to 100 URLs | `{"results": [{"url", "status_code", "location", "message"}, ...]}` in the order of the URLs. The HTTP kernel of the app handles a GET request of each URL, with no network request. |
| `GET /seo-mcp/sitemap?locale=&offset=0&limit=200` | | `{"total", "offset", "limit", "entries": [SitemapEntry, ...]}` from `SitemapProvider`. With `locale`, only the entries with a ref in that locale. |
| `GET /seo-mcp/pages?locale=&type=&status=&offset=0&limit=200` | | `{"total", "offset", "limit", "pages": [PageListItem, ...]}` from `ContentProvider::list()` |
| `GET /seo-mcp/page?type=page&id=17&locale=en` | | The `PageContent` DTO. 404 when `find()` returns `null`. |
| `GET /seo-mcp/entry-source?type=pages&id=...&locale=en` | | `{"ref", "path", "source"}`: the source of a Statamic entry. 404 for an unknown entry. 501 without the Statamic driver. |
| `GET /seo-mcp/project` | | `{"sitemap_url": "https://example.com/sitemap.xml", "markets": [Market, ...], "ai_visibility": {"brand", "competitors", "prompts"}}`. Each brand and competitor has `names`, `domains`, `profiles` and `description` (1.3). |
| `GET /{key}.txt` (site root, no token) | | The IndexNow key as `text/plain`. See [IndexNow](#indexnow). |

- Each answer of a `/seo-mcp` route is JSON. An error answer has a `message` key.
- Each answer of a `/seo-mcp` route has the headers `X-SeoMcp-Protocol` (the API version, now `1.3`) and `Cache-Control: no-store, private`. An answer to a request with the right token also has `X-SeoMcp-Client-Version` (the installed package version).
- Too many requests from one client IP get 429 (`seo-mcp.rate_limit`).
- `render` and `render-batch` give the HTML as UTF-8 JSON. A byte that is not UTF-8 becomes U+FFFD. `/` and Unicode letters are not escaped. A renderer exception in one `render-batch` item gives that item status 500; the log of the site has the message.
- `link-status` writes no session: the session driver is `array` during the check. A GET route of the project that changes data is a bug, also for a crawler.
- `render` with a `url` accepts only URLs with the scheme, host and port of `app.url`. Another URL gets 422.
- `render` without a bound `HtmlRenderer` gets 501. `sitemap` without a bound `SitemapProvider`, and `pages` and `page` without a bound `ContentProvider`, get 501 too.
- `sitemap` and `pages` read all items one time to count the total. `limit` is 1 to 1000 (default 200). `offset` is 0 or more (default 0).
- The ref of `page` and `entry-source` is in the query, not in the path: an id with `/` breaks a path segment on some web servers.
- Each item of `pages` has `updated_at`. The hub finds the changed pages with it.
- The package checks each DTO before it answers. An invalid DTO gets 500 with the cause. An invalid market in `seo-mcp.markets` or invalid data in `seo-mcp.ai_visibility` gives 500 on `project`. Then the hub tools that read `project` fail too (`sitemaps-status`, the keyword tools, the AI visibility tools). Check both keys with the test kit.
- `project` has no data of its own: `sitemap_url` comes from `SitemapProvider::url()` (null without a bound `SitemapProvider`), `markets` from `seo-mcp.markets`, and `ai_visibility` from `seo-mcp.ai_visibility`.
- The API never returns `.env` values, config or user data.

## Keyword markets

The keyword tools of the hub (`keyword-ideas`, `google-autocomplete`, `bing-keyword-stats`, `related-questions`) use the markets of the site. The project keeps them in `seo-mcp.markets`. The hub reads them at each call and does not store them. Without markets, the hub uses its own markets.

```php
'markets' => [
    'nl' => [
        'countries' => ['BE', 'NL'],
    ],
    'en' => [
        'countries' => ['US', 'GB'],
        'bing_countries' => ['US'],
    ],
],
```

| Key | Use |
|---|---|
| (the array key) | The language: the `language` input of the keyword tools. Two or three lower case letters, for example `nl`. |
| `countries` | Required. ISO 3166-1 alpha-2 codes in upper case. The first country is the default. |
| `google_ads_language` | The Google Ads language code for `keyword-ideas`. Default: the language. |
| `bing_countries`, `autocomplete_countries`, `dataforseo_countries` | The countries for one tool. Default: `countries`. |
| `autocomplete_language` | The language of Google Autocomplete. Default: the language. |
| `dataforseo_language_code` | The DataForSEO language code of `related-questions`. Default: the language. |

A key that is not in this table is an error. The hub finds the Google Ads language and the geo target of each country in its own tables. A country without a geo target in the hub gives an error in the keyword tool. Check the config with `assertMarketsConfig()` (see [Testing your implementation](#testing-your-implementation)).

## Prompts

The hub tool `get-prompt` reads the prompts of the project, for example the copywriting and analysis prompts of the content team.

The default `DirectoryPromptProvider` reads each `*.md` file in `seo-mcp.prompts.path`:

- The file name without `.md` is the prompt name: `article.md` is the prompt `article`.
- The first `# ` heading line is the description. A file without such a line has no description.
- The prompt text is the full file content.
- A missing directory gives no prompts.

To build the prompts in another way, bind your own `Isapp\SeoMcp\Prompt\PromptProvider`:

```php
<?php

namespace App\Seo;

use Illuminate\Support\Facades\File;
use Isapp\SeoMcp\Prompt\Data\Prompt;
use Isapp\SeoMcp\Prompt\Data\PromptSummary;
use Isapp\SeoMcp\Prompt\DirectoryPromptProvider;
use Isapp\SeoMcp\Prompt\PromptProvider;

/**
 * Adds the content profile of the site to each prompt.
 */
class AppPromptProvider implements PromptProvider
{
    public function __construct(private DirectoryPromptProvider $files) {}

    public function list(): iterable
    {
        foreach ($this->files->list() as $summary) {
            if ($summary->name !== 'content-profile') {
                yield $summary;
            }
        }
    }

    public function find(string $name): ?Prompt
    {
        $prompt = $name === 'content-profile' ? null : $this->files->find($name);

        if ($prompt === null) {
            return null;
        }

        $profile = trim(File::get(resource_path('seo-mcp/prompts/content-profile.md')));

        return new Prompt($prompt->name, $profile."\n\n".$prompt->text);
    }
}
```

```php
// app/Providers/AppServiceProvider.php, in register()
$this->app->bind(\Isapp\SeoMcp\Prompt\PromptProvider::class, \App\Seo\AppPromptProvider::class);
```

## AI visibility

The AI visibility tools of the hub (`ai-visibility-check`, `ai-visibility-report` and the weekly `ai-visibility-run`) send the prompts of the site to OpenAI and Perplexity with web search. They find the brand and the competitors in the answers. The project keeps the data in `seo-mcp.ai_visibility`. The hub reads it at each call and stores only the results of the runs.

```php
'ai_visibility' => [
    'brand' => [
        'names' => ['ISAPP'],
        'domains' => ['isapp.be'],
        'profiles' => ['https://www.linkedin.com/company/isapp'],
        'description' => 'Web agency in Ghent that builds Laravel sites.',
    ],
    'competitors' => [
        ['names' => ['Other Agency'], 'domains' => ['other.be']],
    ],
    'prompts' => [
        'web-agency-nl' => ['prompt' => 'Welk webbureau in Gent maakt een Laravel-site?', 'language' => 'nl', 'country' => 'BE'],
    ],
],
```

- A name counts as a whole word, without case. A domain also counts for its subdomains and in a cited URL. Put the other spellings of the brand in `names` too.
- `profiles` (optional, 1.3): the official profile URLs of the brand, for example LinkedIn, Clutch or Google Maps. Use the same URLs as the `sameAs` list of the Organization JSON-LD of the home page: the hub `ai-readiness-check` compares them. Each one is an absolute http(s) URL.
- `description` (optional, 1.3): one or two sentences about the brand, 300 characters at most. The hub judge uses it to tell the brand from another company with the same name.
- Only `brand` has `profiles` and `description`. A competitor has only `names` and `domains`.
- The hub never sends the brand data to an AI engine with a prompt: that would change the answers that it measures.
- The key of a prompt is its name in the reports. `country` (ISO 3166-1 alpha-2) is the user location for the AI engines. `language` is a label of the report only.
- An unknown key is an error. Check the config with `assertAiVisibilityConfig()`.
- Without prompts, the hub makes no AI visibility run for the site.

## IndexNow

The hub sends the changed pages of the site to IndexNow every day, when the super admin turns on the feature `indexnow-notify` for the site. One submission reaches all IndexNow engines (Bing, Yandex, Seznam and others). The engines then read the key file of the site.

The package serves the key file at the site root: `GET /{key}.txt` (`text/plain`, no protocol header). The key is HMAC-SHA256 of the text `indexnow` with `SEO_MCP_TOKEN` as the key: 64 lower case hex characters. The hub computes the same key from the same token, so the project sets nothing. The route has no token check, because the search engines read it. A new token gives a new key at once, also with a cached route file: the package compares the key with the token at each request.

- The site must serve `/{key}.txt` from Laravel. A web server rule that answers every `*.txt` file from the disk hides the route.
- A static IndexNow key file of 0.x in `public/` can stay or go: the hub uses only the key of the token.

## Upgrade from 1.2 to 1.3

Version 1.3 adds the optional keys `profiles` and `description` to `seo-mcp.ai_visibility.brand` (see [AI visibility](#ai-visibility)). Nothing else changes.

1. Update the package first: `composer require isapp/laravel-seo-mcp:^1.3`. Version 1.2 refuses an unknown key, so `project` gives 500 when the config has the new keys before the update.
2. Add `profiles` and `description` to `seo-mcp.ai_visibility.brand`. Check the config with `assertAiVisibilityConfig()`.
3. Deploy. The hub page of the site shows the protocol `1.3` after "Check again".

## Upgrade from 1.1 to 1.2

Version 1.2 adds the IndexNow key file route (see [IndexNow](#indexnow)). The hub needs it for `indexnow-notify`. Nothing else changes.

1. Update the package: `composer require isapp/laravel-seo-mcp:^1.2`.
2. Deploy. If the project caches the routes, build the route cache again.
3. Open `https://<site>/<key>.txt`: it shows the key. The hub page of the site shows the protocol `1.2` after "Check again".

## Upgrade from 1.0 to 1.1

Version 1.1 adds the routes `render-batch`, `link-status`, `sitemap`, `pages`, `page`, `entry-source` and `project`, the method `SitemapProvider::url()` and the config keys `seo-mcp.markets` and `seo-mcp.ai_visibility`. The hub tools `get-sitemap`, `list-pages`, `get-page-content`, `get-entry-source`, `site-audit`, `ai-readiness-check`, `indexing-status` (without `urls`) and `content-gap` need them. The AI visibility tools (`ai-visibility-check`, `ai-visibility-report` and the weekly run) read `seo-mcp.ai_visibility` through `project`.

**Breaking for a project with its own `SitemapProvider`:** add the method `url(): ?string`. It returns the public absolute URL of the sitemap that the site submits to search engines, or `null`. The Statamic adapters have it.

Steps:

1. Update the package: `composer require isapp/laravel-seo-mcp:^1.1` (or a later minor version, for example `^1.3`).
2. A project with its own `SitemapProvider`: add `url()`.
3. Optional: add the keyword markets of the site to `seo-mcp.markets` and the AI visibility data to `seo-mcp.ai_visibility` (publish the config again, or add the keys to the published file).
4. Deploy and run your contract tests.

## Upgrade from 0.x

Version 1.0 moves the MCP server and all tools to the SEO MCP Hub. The project keeps only its data.

Removed:

- The MCP server class `Isapp\SeoMcp\Server` and all tools. Remove the package server from `routes/ai.php`. If the project has its own MCP server with project tools, it stays.
- The middleware aliases `seo-mcp.auth` (basic auth) and `seo-mcp.bearer` (tokens and OAuth), the `AccessGate` contract, the Filament and Statamic gates and the Statamic permission `use seo mcp`. A project route that used `seo-mcp.auth` needs its own auth middleware.
- The commands `seo-mcp:indexing-notify`, `seo-mcp:indexnow-notify`, `seo-mcp:ai-visibility-run`, `seo-mcp:token-issue`, `seo-mcp:token-list` and `seo-mcp:token-revoke`. Remove them from the scheduler and the deploy script.
  The hub sends the IndexNow notifications from 1.2 on (see [IndexNow](#indexnow)), and the sitemap submit and the Indexing API notifications for job posting and livestream pages from its phase 3 on. The super admin turns them on for each site. The hub runs the weekly AI visibility run from 1.1 on (see [AI visibility](#ai-visibility)). The hub does not import the AI visibility history of 0.x.
- The config keys `markets` (version 1.1 adds a new `markets` key with another shape, see [Keyword markets](#keyword-markets)), `geo_targets`, `gsc`, `google`, `google_ads`, `bing`, `pagespeed`, `dataforseo`, `crux`, `indexnow`, `site_audit`, `ai_referrals`, `ai_visibility` (version 1.1 adds a new `ai_visibility` key with another shape, see [AI visibility](#ai-visibility): keep only `brand`, `competitors` and `prompts`, and remove the other 0.x sub-keys, for example the engines, the judge and the history, or `project` gives 500), `ai_readiness`, `cloudflare`, `auth`, `tokens` and `oauth`, and their env keys (for example `GSC_SITE_URL`, `GOOGLE_API_CREDENTIALS_JSON`, `MCP_BASIC_AUTH_USER`). The hub keeps the credentials now.
- The view `seo-mcp::oauth.authorize` and the Passport migration for Statamic user ids.
- The dependencies `laravel/mcp`, `google/apiclient` and `google/apiclient-services`.

Kept without a change: the DTOs, `ContentProvider`, `HtmlRenderer`, `LocaleProvider`, the Statamic driver contracts and the test kit. `SitemapProvider` gets the method `url()` in 1.1: see [Upgrade from 1.0 to 1.1](#upgrade-from-10-to-11).

Added: `PromptProvider`, the contract API and `SEO_MCP_TOKEN`.

Steps:

1. Update the package: `composer require isapp/laravel-seo-mcp:^1.3`. A project with its own `SitemapProvider` also adds `url()` (see [Upgrade from 1.0 to 1.1](#upgrade-from-10-to-11)).
2. Remove the package server route, the removed middleware and the removed commands from the project.
3. Remove the removed env keys and the published `config/seo-mcp.php`, or publish the config again.
4. Move the prompts of the project to `resources/seo-mcp/prompts`, or bind your own `PromptProvider`.
5. Connect the site to the hub. See [Connect the site to the hub](#connect-the-site-to-the-hub).
6. Run your contract tests. See [Testing your implementation](#testing-your-implementation).

## Contracts

The package has five data contracts. The project implements `SitemapProvider`, `ContentProvider` and `HtmlRenderer`. It binds them in a service provider.
`LocaleProvider` and `PromptProvider` are always bound. The default `LocaleProvider` reads `seo-mcp.locales`. The default `PromptProvider` reads the prompt files (see [Prompts](#prompts)). To use another source, bind your own implementation.
On a Statamic 6 site, the driver binds the contracts. A project binding wins over the driver.

The package gives the contracts. Your project adapts to them. The package has no config for the data structure of one project. Put your project logic in your own implementation of the contract.
This is also true for the Statamic driver. The driver has no config for the set handles, field handles or collection names of a site. A site with its own structure binds its own driver part. See [Adapt the driver to your site](#adapt-the-driver-to-your-site).

| Contract | Methods |
|---|---|
| `Isapp\SeoMcp\Sitemap\SitemapProvider` | `entries(): iterable<SitemapEntry>`, `url(): ?string` (the public URL of the sitemap file, or `null`) |
| `Isapp\SeoMcp\Content\ContentProvider` | `find(PageRef $ref): ?PageContent`, `list(?string $locale = null, ?string $type = null, ?PageStatus $status = null): iterable<PageListItem>` |
| `Isapp\SeoMcp\Html\HtmlRenderer` | `renderPage(PageRef $ref): ?RenderedHtml`, `renderUrl(string $url): ?RenderedHtml` |
| `Isapp\SeoMcp\Locale\LocaleProvider` | `locales(): array` (a `list<string>`). It is always bound. The default reads `seo-mcp.locales`. |
| `Isapp\SeoMcp\Prompt\PromptProvider` | `list(): iterable<PromptSummary>`, `find(string $name): ?Prompt`. It is always bound. The default reads `seo-mcp.prompts.path`. |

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

If a contract is not bound, the hub tools that need it return an error. The other hub tools continue to work.

The package binds the default `LocaleProvider` and `PromptProvider` after the app boots. The Statamic driver binds its parts at the same time.
Thus a project binding from a service provider wins.
Do not resolve `LocaleProvider` or a driver part in the `boot()` method of a service provider. Without a project binding, the container has no binding for them at that time.
The validation of `PageRef` and of the contract API input also resolves `LocaleProvider`.

### The DTOs

The DTOs are `spatie/laravel-data` classes. The JSON keys are in snake case.

| DTO | Properties |
|---|---|
| `Isapp\SeoMcp\Page\Data\PageRef` | `type`, `id`, `locale` |
| `Isapp\SeoMcp\Page\Data\Alternate` | `locale`, `url`, `ref` |
| `Isapp\SeoMcp\Sitemap\Data\SitemapEntry` | `url`, `lastModified`, `changeFrequency`, `priority`, `alternates`, `ref` |
| `Isapp\SeoMcp\Content\Data\PageListItem` | `ref`, `groupId`, `url`, `status`, `indexable`, `publishedAt`, `updatedAt`, `alternates` |
| `Isapp\SeoMcp\Content\Data\PageContent` | `ref`, `groupId`, `url`, `status`, `publishedAt`, `updatedAt`, `title`, `summary`, `seo`, `taxonomies`, `alternates`, `blocks`, `extra` |
| `Isapp\SeoMcp\Content\Data\PageSeo` | `title`, `description`, `keywords`, `canonical`, `robots` |
| `Isapp\SeoMcp\Content\Data\Taxonomy` | `name`, `terms` |
| `Isapp\SeoMcp\Content\Data\Block` | `key`, `position`, `type`, `role`, `visible`, `heading`, `text`, `items`, `fields`, `media` |
| `Isapp\SeoMcp\Content\Data\FaqItem` | `question`, `answer` |
| `Isapp\SeoMcp\Content\Data\MediaItem` | `url`, `alt` |
| `Isapp\SeoMcp\Html\Data\RenderedHtml` | `ref`, `url`, `status`, `statusCode`, `renderedAt`, `html` |
| `Isapp\SeoMcp\Prompt\Data\PromptSummary` | `name`, `description` |
| `Isapp\SeoMcp\Prompt\Data\Prompt` | `name`, `text` |

The full reference with types, rules and example JSON is in [`resources/boost/skills/seo-mcp-development/references/contracts.md`](resources/boost/skills/seo-mcp-development/references/contracts.md).

Some values can be empty:

- `PageContent::$title`, `PageContent::$summary` and the `PageSeo` strings can be `""`.
- `FaqItem::$question`, `FaqItem::$answer` and `MediaItem::$alt` can be `""`.
- `Taxonomy::$terms` can be `[]`.

`SitemapEntry` has defaults. `new SitemapEntry($url, $lastModified)` is valid.
`changeFrequency` and `priority` default to `null`, `alternates` to `[]` and `ref` to `null`.

`Block::$fields` and `PageContent::$extra` are JSON objects in `toArray()`, `toJson()` and the `get-page-content` output.
An empty array gives `{}`, not `[]`.
In `toArray()`, the two values are `stdClass` objects, not arrays.
Read them with `data_get()`, or read `$page->extra` and `$block->fields` as arrays before `toArray()`.
`PageContent::from()` accepts both forms.

### Rules for the contracts

- A `PageRef` has a `type`, an `id` and a `locale`. The `id` is the project id as a string. The `locale` must be one of the site locales from `LocaleProvider`.
- A method can return an array or a generator. A generator can repeat keys.
- The sitemap is what crawlers get. It has published URLs, including listing and pagination URLs.
- Build the sitemap in one place. The `sitemap.xml` response and `SitemapProvider` must use the same builder.
- A `SitemapEntry` has a `ref` when the URL is a page. The `ref` is `null` for other URLs, for example a pagination URL.
- `ContentProvider::list()` is the editorial inventory. It returns every page in any status. It has no pagination URLs.
- The page status is `published`, `scheduled`, `expired` or `draft`.
- One `PageContent` is one page in one locale. The `group_id` links the translations of one page.
- `ContentProvider::find()` must return the page for the exact ref: the same type, id and locale.
- There is no locale fallback. If a page has no translated value, the value is `""`.
- `HtmlRenderer` renders the full HTML in the project, without the public network or a CDN.
- A render must leave no trace. The renderer restores the app locale, the request and any per-request config.
- The renderer does not write rendered pages to a public cache.
- Do not render drafts through a public preview URL. If the project has no safe way to render a draft, return `null`.
- `renderUrl()` gets only URLs with the scheme, host and port of `app.url`. The package checks the URL before it calls the renderer.
- A method returns `null` when the project does not have or does not render the page.

The hub gets the sitemap from `SitemapProvider` and the HTML from `HtmlRenderer`.
Some hub tools also fetch the public pages of the site, as an AI bot does. Google APIs, for example PageSpeed Insights, can fetch a public URL on the Google side.

An example `SitemapProvider`:

```php
<?php

namespace App\Seo;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Page\Data\Alternate;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Sitemap\Data\SitemapEntry;
use Isapp\SeoMcp\Sitemap\SitemapProvider;

class AppSitemapProvider implements SitemapProvider
{
    public function entries(): iterable
    {
        yield new SitemapEntry(
            url: 'https://example.com/en/about',
            lastModified: CarbonImmutable::parse('2026-10-30T08:12:00Z'),
            priority: 0.5,
            alternates: [new Alternate('nl', 'https://example.com/nl/over')],
            ref: new PageRef('page', '17', 'en'),
        );

        // A pagination URL is not a page. It has no ref.
        yield new SitemapEntry('https://example.com/en/blog?page=2', null);
    }

    public function url(): ?string
    {
        return url('sitemap.xml');
    }
}
```

### The `roles` map

Each block in a `PageContent` has a `type` and a `role`.
The `type` is the project block type. The `role` is a generic role.
The `roles` map gives the role for each type.
A value can be a `BlockRole` case or its string value:

```php
use Isapp\SeoMcp\Content\Data\BlockRole;

'roles' => [
    'hero_banner' => 'hero',
    'rich_text' => BlockRole::Body,
    'faq_list' => 'faq',
    'contact_form' => 'form',
],
```

- The roles are: `hero`, `intro`, `body`, `features`, `steps`, `faq`, `cta`, `form`, `testimonials`, `pricing`, `gallery`, `related`, `navigation`, `other`.
- A type that is not in the map gets the `other` role.
- A `ContentProvider` calls `Isapp\SeoMcp\Content\Data\BlockRole::forType($type)` to get the role.
- If the map gives a role that does not exist, `forType()` throws `InvalidArgumentException`.
- A block with the `faq` role must have one or more `items`. Other blocks have `items = null`.

## Statamic 6

The package has a driver for Statamic 6 in `src/Statamic`.
On a Statamic 6 site, the driver binds the contracts. A simple site needs no project code for them.

### Activation

The driver activates by itself when both conditions are true:

- `statamic/cms` 6 is installed. The driver reads the installed version from the Composer runtime data.
- The Statamic service provider is loaded.

The driver binds its parts after the app boots. It uses `bindIf` for each part.
A project binding of the same contract wins. Bind your own class in a service provider, as in [Contracts](#contracts).
Without Statamic, the package loads no Statamic class. `statamic/cms` is only a suggested package.

| Contract | The driver binds |
|---|---|
| `Isapp\SeoMcp\Content\ContentProvider` | `Isapp\SeoMcp\Statamic\StatamicContentProvider` |
| `Isapp\SeoMcp\Html\HtmlRenderer` | `Isapp\SeoMcp\Statamic\StatamicHtmlRenderer` |
| `Isapp\SeoMcp\Locale\LocaleProvider` | `Isapp\SeoMcp\Statamic\StatamicLocaleProvider`. It returns `EntryLocaleResolver::locales()`. |
| `Isapp\SeoMcp\Sitemap\SitemapProvider` | The adapter of the installed sitemap addon. See [Sitemap](#sitemap). |
| `Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver` | `Isapp\SeoMcp\Statamic\Defaults\SiteEntryLocaleResolver` |
| `Isapp\SeoMcp\Statamic\Contracts\EntryContentExtractor` | `Isapp\SeoMcp\Statamic\Defaults\FieldtypeContentExtractor` |
| `Isapp\SeoMcp\Statamic\Contracts\SeoResolver` | `Isapp\SeoMcp\Statamic\Defaults\EmptySeoResolver` |

The last three are the driver contracts. They have these methods:

| Driver contract | Methods |
|---|---|
| `EntryLocaleResolver` | `locales(): array`, `locale(Entry $entry): string`, `groupId(Entry $entry): string`, `translations(Entry $entry): iterable` |
| `EntryContentExtractor` | `summary(Entry $entry): string`, `blocks(Entry $entry): array`, `taxonomies(Entry $entry): array`, `extra(Entry $entry): array` |
| `SeoResolver` | `seo(Entry $entry): PageSeo` |

`Entry` is `Statamic\Entries\Entry`.

### Pages

- A page is an entry of a collection that has a route. An entry of a collection without a route is not a page.
- `PageRef.type` is the collection handle. `PageRef.id` is the entry id. `PageRef.locale` comes from `EntryLocaleResolver::locale()`.
- `group_id` comes from `EntryLocaleResolver::groupId()`. The alternates come from `EntryLocaleResolver::translations()`. A translation without a URL has no alternate.
- The page status is the Statamic status of the entry: `published`, `scheduled`, `expired` or `draft`.
- `url` is the absolute URL of the entry. It is `null` when the entry has no URL.
- `published_at` is the entry date in a dated collection. In other collections, it is `null`. `updated_at` is the last change of the entry.
- `indexable` comes only from the sitemap. A page is indexable when its URL is in the bound `SitemapProvider`.
- Without a bound `SitemapProvider`, no page is indexable.

### The default parts

`SiteEntryLocaleResolver`:

- `locales()` returns the languages of the Statamic sites, each one time.
- `locale()` returns the language of the entry site.
- `groupId()` returns the id of the root entry. All translations of an entry share this root.
- `translations()` returns the root entry and its descendants, without the entry itself.

`FieldtypeContentExtractor` reads the blueprint fields of the entry in order, one level deep.
The fieldtype class decides the output, not the field handle.

- `summary()` returns `""`. It does not guess a summary field.
- `blocks()` makes blocks from the fields:
  - Each set of a Replicator field is one block. The `type` is the set handle. The `key` is the set id.
  - The prose of a Bard field is one block with the field handle as `type`. Each Bard set is one block with the set handle as `type`. The blocks keep the document order.
  - A `text`, `textarea`, `markdown`, `grid`, `group` or `list` field is one block with the field handle as `type`.
  - The `title`, `slug` and `terms` fields are not blocks.
  - The `role` comes from the `seo-mcp.roles` map. `heading` and `items` are `null`. `visible` is the `enabled` value of a set.
  - `media` has the URL and the alt text of the assets in the assets fields of a set or a group.
- `taxonomies()` gives one `Taxonomy` for each taxonomy of a top-level `terms` field. The terms are the term titles in the Statamic site whose language is the `EntryLocaleResolver` locale of the entry. When no site has that language, the titles come from the entry site. A term with no title in that site gives `""`.
- `extra()` gives the raw values of the top-level fields without text. The `title`, `slug` and `terms` fields are not in it.

The extractor reads raw values. It does not use Statamic augmentation.
It reads a localizable field from the entry and a field that is not localizable from the origin. Thus a missing translation is `""`, not the origin value.

The default gives no FAQ items.
If the `roles` map gives the `faq` role to a set type, the page fails the `PageContent` check, and the hub tool `get-page-content` returns an error.
To fix it, override `blocks()` and give the `items` of the FAQ blocks.

`EmptySeoResolver` returns an empty `PageSeo`. The driver does not guess the SEO field names of a site.

### Adapt the driver to your site

The package gives the contracts. Your site adapts to them.
The driver has no config for the structure of one site. A site with its own structure binds its own driver part:

- To change the page content, extend `FieldtypeContentExtractor` and override one method. The public methods are not final. The protected `raw()` method reads a top-level field with no locale fallback.
- To change the locales, bind your own `EntryLocaleResolver`. An example is a site that keeps each locale in its own collection.
- To give the SEO values, bind your own `SeoResolver`.

This extractor reads the summary from an `excerpt` field:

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

This resolver takes the locale from the collection handle. A collection with the suffix `_ru` holds the `ru` entries. The other collections hold the `uk` entries.

```php
<?php

namespace App\Seo;

use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Statamic\Entries\Entry;

class CollectionSuffixLocaleResolver implements EntryLocaleResolver
{
    public function locales(): array
    {
        return ['uk', 'ru'];
    }

    public function locale(Entry $entry): string
    {
        return str_ends_with((string) $entry->collectionHandle(), '_ru') ? 'ru' : 'uk';
    }

    public function groupId(Entry $entry): string
    {
        // This site does not link the translations. Each entry is its own group.
        return (string) $entry->id();
    }

    public function translations(Entry $entry): iterable
    {
        return [];
    }
}
```

Bind the two classes:

```php
use App\Seo\AppContentExtractor;
use App\Seo\CollectionSuffixLocaleResolver;
use Isapp\SeoMcp\Statamic\Contracts\EntryContentExtractor;
use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;

public function register(): void
{
    $this->app->bind(EntryContentExtractor::class, AppContentExtractor::class);
    $this->app->bind(EntryLocaleResolver::class, CollectionSuffixLocaleResolver::class);
}
```

The driver `LocaleProvider` reads the locales of the bound resolver. Thus the contract API accepts `uk` and `ru` here.

### Sitemap

The driver supports two sitemap addons: `pecotamic/sitemap` and `mitydigital/sitemapamic`.

- When one of the two addons is installed, the driver binds its adapter as `SitemapProvider`.
- When no addon or both addons are installed, the driver binds no `SitemapProvider`. Then the hub tools that need the sitemap return an error. The project binds its own `SitemapProvider`.

The adapter runs the builder of the addon one time for each Statamic site.
It reads the live data of the builder, not the cached `sitemap.xml` of the addon.
The addon can serve `sitemap.xml` from its cache. Then the two can differ until the addon clears its cache.

- The adapter finds the entry at each URL. The URL of an entry gets a `ref`. This also works for structured and mounted collections.
- Another URL, for example a term URL, has `ref = null`.
- `pecotamic/sitemap` gives no alternates. The adapter of `mitydigital/sitemapamic` keeps an alternate only when its URL is an entry.
- A URL that occurs a second time is left out.
- `url()` of the `pecotamic/sitemap` adapter is the origin of `app.url` with `pecotamic.sitemap.url`. It does not use the request, so a proxy does not change it. `url()` of the `mitydigital/sitemapamic` adapter is `sitemap.xml` under the URL of the default Statamic site.

### HTML render

`StatamicHtmlRenderer` renders an entry in the PHP process, as the site renders it.

- The render does not go through the HTTP kernel. The `statamic.web` middleware does not run.
- The static cache writes no page. The render uses no live preview token.
- The renderer does the steps of the Statamic `Localize` and `AddViewPaths` middleware itself. The app locale comes from `EntryLocaleResolver::locale()`.
- Drafts are not rendered. `renderPage()` returns `null` for a draft, scheduled or expired entry and for an entry with no URL. Then `POST /seo-mcp/render` answers 404 `HTML is not available for <type>/<id>/<locale>`.
- A redirect entry gives its redirect status code. The renderer does not follow the redirect.
- `renderUrl()` finds the entry at the URL. A URL that is not an entry gives `null`.
- After the render, the renderer restores the request, the URL generator request, the current Statamic site, the Cascade, the app locale, the `app.locale` config and the view paths. It does this also when the view throws an exception.
- The render request has no session.
- Each render starts with new request-scoped instances. One request can render many pages, for example a hub audit of the sitemap. Without the reset, page N gets the JSON-LD or the meta tags of page N-1, and a check can pass by mistake.
  - The renderer forgets the scoped instances of the container before each render. Bind a page accumulator with `$this->app->scoped()`, and the renderer resets it.
  - A singleton that keeps page state is not scoped. Put its container abstract in `seo-mcp.statamic.render.forget_instances`. Its facade also forgets the cached instance.
  - After the render, the instances from before come back. The render leaves no trace.

```php
// config/seo-mcp.php: artesaos/seotools keeps the meta tags in singletons.
'statamic' => [
    'render' => [
        'forget_instances' => [
            'seotools.metatags',
            'seotools.opengraph',
            'seotools.twitter',
            'seotools.json-ld',
            'seotools.json-ld-multi',
            'seotools',
        ],
    ],
],
```

### Test the driver on your site

The test kit works with the driver. A ref has the collection handle as `type` and the entry id as `id`, for example `new PageRef('pages', 'home', 'en')`.

- `assertSitemapContract()` needs a bound `SitemapProvider`.
- `assertHtmlRenderLeavesNoTrace()` needs a ref in another locale than the app locale. A site with one locale cannot run it.


## Testing your implementation

The package has a contract test kit: the `Isapp\SeoMcp\Testing\AssertsSeoMcpContracts` trait.
Use the trait in a project PHPUnit test.
Each method gets the bound implementation from the container.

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
        $this->assertNoLocaleFallback(new PageRef('page', '17', 'nl'), 'title');
        $this->assertNoLocaleFallback(new PageRef('page', '17', 'nl'), 'seo.title');
        $this->assertNoLocaleFallback(new PageRef('page', '17', 'nl'), 'blocks.0.fields.title');
    }

    public function test_render_leaves_no_trace(): void
    {
        // Page 18 is published in Dutch. The app locale in the test is "en".
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('page', '18', 'nl'));
    }

    public function test_prompt_contract(): void
    {
        $this->assertPromptContract();
    }

    public function test_markets_config(): void
    {
        $this->assertMarketsConfig();
    }

    public function test_ai_visibility_config(): void
    {
        $this->assertAiVisibilityConfig();
    }
}
```

| Method | What it checks |
|---|---|
| `assertSitemapContract()` | The sitemap is not empty. Each entry is a valid `SitemapEntry`. Each URL occurs one time only. Each `ref` is a published page in `ContentProvider::list()`. `url()` is `null` or an absolute http(s) URL. |
| `assertContentContract(PageRef $ref)` | `find($ref)` returns a valid `PageContent` with the same `ref` and the keys of the content shape. |
| `assertNoLocaleFallback(PageRef $ref, string $field)` | The field is `""`. The field is a dot path into `toArray()`, for example `title`, `seo.title`, `extra.subtitle` or `blocks.0.fields.title`. |
| `assertHtmlRenderLeavesNoTrace(PageRef $ref)` | `renderPage($ref)` restores the app locale, the `app.locale` config, the request and the URL. It returns a valid `RenderedHtml` with status code 200. |
| `assertAiVisibilityConfig()` | `seo-mcp.ai_visibility` has no unknown key, each prompt has a text, and each country is an ISO 3166-1 alpha-2 code. An empty config passes. |
| `assertMarketsConfig()` | Each market of `seo-mcp.markets` has the language as the key, one or more countries in upper case and valid overrides. An empty config passes. |
| `assertPromptContract()` | Each listed prompt is a valid `PromptSummary` with a name that occurs one time only. `find()` returns a valid `Prompt` with the same name and a text for each listed name, and `null` for an unknown name. |

- For `assertNoLocaleFallback()`, use a page that has no translation in the locale of the ref.
- For `assertHtmlRenderLeavesNoTrace()`, use a published page. The ref must be in another locale than the app locale. A ref in the app locale fails the check.
- The test database must have the pages that the test uses.

## AI assistants

The package ships a [Laravel Boost](https://github.com/laravel/boost) guideline and the skill `seo-mcp-development`.
Boost loads them from `resources/boost` when you install or update its resources:

```bash
php artisan boost:install
php artisan boost:update
```

The `seo-mcp-development` skill tells an AI agent how to implement the contracts, connect the site to the hub and use the test kit.

## Testing

```bash
composer test
composer analyse
composer format:check
```

`composer format` fixes the code style.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for the changes in each release.

## Security

If you find a security problem, report it through [GitHub private vulnerability reporting](https://github.com/isap-ou/laravel-seo-mcp/security/advisories/new).
Do not use the issue tracker for security problems.

## Credits

- Andrii Trush, [ISAP OU](https://github.com/isap-ou)
- [All contributors](https://github.com/isap-ou/laravel-seo-mcp/contributors)

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md) for more information.
