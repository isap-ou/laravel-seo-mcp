# Changelog

All notable changes to `isapp/laravel-seo-mcp` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
This project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.3.0] - 2026-11-28

Version 1.3 lets the project send the official profiles and a short description of its brand. See "Upgrade from 1.2 to 1.3" in `README.md`.

### Added

- The optional keys `profiles` (absolute http(s) URLs) and `description` (300 characters at most) in `seo-mcp.ai_visibility.brand`. `GET /seo-mcp/project` returns them for the brand, and `[]` and `null` for each competitor. The hub `ai-readiness-check` compares the profiles with the `sameAs` list of the home page Organization JSON-LD, and the hub judge uses the description to find the brand in an answer. A competitor accepts only `names` and `domains`. The protocol version is `1.3`.

## [1.2.0] - 2026-11-24

Version 1.2 lets the hub send the changed pages of the site to IndexNow (Bing, Yandex, Seznam and the other IndexNow engines). See "Upgrade from 1.1 to 1.2" in `README.md`.

### Added

- The IndexNow key file `GET /{key}.txt` at the site root. The key is HMAC-SHA256 of the text `indexnow` with `SEO_MCP_TOKEN` as the key (64 lower case hex characters, `Isapp\SeoMcp\IndexNow\IndexNowKey`). The hub derives the same key, so the project sets no other value. The route takes a key of 64 hex characters and answers only the key of the current token (so a token change works also with a cached route file). It has no token check (the search engines read it), has the rate limit and sends `Cache-Control: no-store, private`. A new token gives a new key. The protocol version is `1.2`.

## [1.1.0] - 2026-11-23

Version 1.1 gives the hub the sitemap, the pages, the page content, the Statamic entry source, the sitemap URL, the keyword markets and the AI visibility data of the site. See "Upgrade from 1.0 to 1.1" in `README.md`.

### Added

- The contract API routes `POST render-batch`, `POST link-status` (the status of internal links through the HTTP kernel of the app, with no network request; the internal requests come from `192.0.2.1`, not from the loopback address), `GET sitemap` (with a `locale` filter), `GET pages`, `GET page`, `GET entry-source` and `GET project`. The hub tools `get-sitemap`, `list-pages`, `get-page-content`, `get-entry-source`, `site-audit`, `ai-readiness-check`, `indexing-status` and `content-gap` call them, and `sitemaps-status` and the keyword tools read `project`. The ref of `page` and `entry-source` is in the query. The protocol version is `1.1`.
- The method `SitemapProvider::url(): ?string`: the public URL of the sitemap file. The Pecotamic and Sitemapamic adapters implement it.
- The config key `seo-mcp.markets` with the DTO `Isapp\SeoMcp\Market\Data\Market`: the keyword markets of the site.
- The config key `seo-mcp.ai_visibility` (brand, competitors, prompts) with the DTO `AiVisibilityProfile`. `GET project` gives it to the AI visibility tools of the hub. The test kit method `assertAiVisibilityConfig()` checks it. A 0.x project removes the old sub-keys of `ai_visibility` (engines, judge, history): an unknown key gives 500 on `project`.
- The test kit method `assertMarketsConfig()`. `assertSitemapContract()` also checks `url()`.

### Changed

- `RenderedHtml::html` can be empty: a redirect or an error page can have no body. The check needs only the key.
- **Breaking for a project with its own `SitemapProvider`:** the contract has the new method `url()`. Add it before the update. The owner releases this as a minor version: no other project had its own `SitemapProvider` at the release.

## [1.0.0] - 2026-11-22

Version 1.0 makes the package the site connector of the SEO MCP Hub. The MCP server and all tools move to the hub.
The project keeps only its data. See "Upgrade from 0.x" in `README.md`.

### Added

- The contract API at `/seo-mcp`: `GET locales`, `POST render`, `GET prompts` and `GET prompts/{name}`. The hub calls it with the token of the new env variable `SEO_MCP_TOKEN` (config `seo-mcp.token`) in the `X-SeoMcp-Token` header. Without a token, the package registers no routes.
- The headers `X-SeoMcp-Protocol` (`1.0`) and `Cache-Control: no-store, private` on each contract API answer, and `X-SeoMcp-Client-Version` on each answer to a request with the right token.
- A rate limit on the contract API: `seo-mcp.rate_limit` (`SEO_MCP_RATE_LIMIT`, default 300) requests per minute and client IP. It also counts requests with a wrong token.
- The `PromptProvider` contract with the DTOs `PromptSummary` and `Prompt`. The default `DirectoryPromptProvider` reads the `*.md` files of `seo-mcp.prompts.path` (default `resources/seo-mcp/prompts`).
- The test kit method `assertPromptContract()`.

### Removed

- The MCP server `Isapp\SeoMcp\Server` and all tools, including the unreleased `related-questions` and `content-gap` tools.
- The middleware aliases `seo-mcp.auth` and `seo-mcp.bearer`, the `AccessGate` and `ChecksOAuthGuard` contracts, `FilamentAccessGate`, `StatamicAccessGate` and the Statamic permission `use seo mcp`.
- The commands `seo-mcp:indexing-notify`, `seo-mcp:indexnow-notify`, `seo-mcp:ai-visibility-run`, `seo-mcp:token-issue`, `seo-mcp:token-list` and `seo-mcp:token-revoke`.
- The config keys of the removed parts and their env variables, the OAuth consent view and the Passport migration.
- `ContractNotBound`, `HtmlExtractor` and the `ai-readiness` Boost skill.
- The dependencies `laravel/mcp`, `google/apiclient`, `google/apiclient-services`, `ext-dom` and `ext-libxml`.

## [0.2.0] - 2026-11-10

### Added

- User auth for the MCP route: the `seo-mcp.bearer` middleware. Each user connects with their own account. The gate runs on each request.
- Token mode: named user tokens in a JSON file, without a database. The commands `seo-mcp:token-issue`, `seo-mcp:token-list` and `seo-mcp:token-revoke`.
- OAuth mode with Laravel Passport for claude.ai connectors and ChatGPT (`SEO_MCP_OAUTH_ENABLED`). The package shows its own consent screen without a Vite build and sends a guest to the login of the site. It acts only on requests with the `mcp:use` scope, so other OAuth clients of the app keep their login. A broken Passport database gives 503, and token mode keeps working.
- The `AccessGate` contract. The Statamic driver binds `StatamicAccessGate` (CP login, super user or the new permission `use seo mcp`). On a Filament site, the package binds `FilamentAccessGate` (panel login, `canAccessPanel()`). A project binding wins.
- A migration that changes the Passport `user_id` columns to strings for Statamic UUID user ids. It loads only when the Statamic driver is active and OAuth is on.
- The optional `ChecksOAuthGuard` contract. `FilamentAccessGate` uses it to stop OAuth with 503 when the panel guard and `passport.guard` use different user providers.

## [0.1.0] - 2026-11-09

### Added

- An MCP server base class `Isapp\SeoMcp\Server` with 25 read-only tools: `search-analytics`, `top-pages`, `page-queries`, `inspect-url`, `indexing-status`, `sitemaps-status`, `page-speed-insights`, `crux-history`, `keyword-ideas`, `bing-keyword-stats`, `bing-search-performance`, `bing-crawl-issues`, `bing-inbound-links`, `google-autocomplete`, `ai-visibility-check`, `ai-visibility-report`, `ai-readiness-check`, `ai-crawler-hits`, `ai-referrals`, `site-audit`, `get-sitemap`, `list-pages`, `get-page-content`, `get-page-html` and `get-entry-source`.
- Three contracts for the project to implement: `SitemapProvider`, `ContentProvider` and `HtmlRenderer`.
- The `seo-mcp:indexing-notify` command. It sends the published pages that changed in a period to the Google Indexing API.
- A contract test kit: the `AssertsSeoMcpContracts` trait.
- Laravel Boost resources: a guideline and the `seo-mcp-development` skill.
- The `LocaleProvider` contract. It gives the site locales to the page tools and to `PageRef`. It is always bound. The default `ConfigLocaleProvider` reads `seo-mcp.locales`.
- A Statamic 6 driver. It activates by itself when `statamic/cms` 6 is installed and its service provider is loaded. It binds `ContentProvider`, `HtmlRenderer` and `LocaleProvider` with `bindIf`. A project binding wins.
- The Statamic driver contracts `EntryLocaleResolver`, `EntryContentExtractor` and `SeoResolver`, with the defaults `SiteEntryLocaleResolver`, `FieldtypeContentExtractor` and `EmptySeoResolver`.
- Sitemap adapters for `pecotamic/sitemap` and `mitydigital/sitemapamic`. The driver binds the adapter when exactly one of the two addons is installed.
- The read-only `get-entry-source` tool. It returns the source of one Statamic entry. MCP lists it only when the Statamic driver is active.
- AI visibility: the `ai-visibility-check` tool sends buying prompts to OpenAI (Responses API with web search) and Perplexity (Agent API with web search), several runs each. For each engine, it gives how often the answers mention, cite and recommend the brand, with the sample size, the brand position, the most cited domains and the companies recommended instead.
- The `Isapp\SeoMcp\AiVisibility\Engines\Engine` interface. A project adds an engine with a config key and a driver class.
- An OpenAI judge model reads each answer and lists the recommendations in order. It uses Structured Outputs.
- The `seo-mcp:ai-visibility-run` command. It runs the prompt portfolio and writes one JSON history file through the Laravel filesystem. The disk is `seo-mcp.ai_visibility.history.disk` (`AI_VISIBILITY_DISK`, default `local`). There is no migration.
- The `ai-visibility-report` tool. It reads the history files and gives the runs as a series for each week or month.
- AI readiness: the `ai-readiness-check` tool checks one page or a sitemap slice for AI search and AI assistants: robots.txt for the AI bots (RFC 9309), the page fetch with each AI bot user agent, llms.txt, the Markdown version, JSON-LD, the server text, headings and content heuristics. It gives a score and the fixes in priority order. It fetches only URLs on the host of `app.url`. A failed fetch of this server is `skipped`, not a site problem. Each test request has the user agent marker `seo-mcp-check`.
- The `ai-crawler-hits` tool reads the AI bot requests from the Cloudflare GraphQL Analytics API (Free plan): hits without the test requests of `ai-readiness-check`, test hits, error hits and the top paths.
- The config sections `seo-mcp.ai_readiness` (the AI bots) and `seo-mcp.cloudflare`, and the env keys `CLOUDFLARE_API_TOKEN` and `CLOUDFLARE_ZONE_ID`.
- The Laravel Boost skill `ai-readiness`.
- The config section `seo-mcp.ai_visibility` and the env keys `OPENAI_API_KEY`, `PERPLEXITY_API_KEY`, `AI_VISIBILITY_OPENAI_MODEL`, `AI_VISIBILITY_PERPLEXITY_MODEL`, `AI_VISIBILITY_JUDGE_MODEL` and `AI_VISIBILITY_DISK`.
- The config key `seo-mcp.statamic.render.forget_instances`. It names the singletons that the Statamic renderer resets before each render.

- `sitemaps-status` lists the sitemaps that are submitted in Search Console, with their errors, warnings, pending state and submitted URLs.
- `crux-history` reads the CrUX History API: the p75 and the good share of LCP, INP, CLS, FCP and TTFB for 1 to 40 periods. The config key `seo-mcp.crux.api_key` (`CRUX_API_KEY`, default `PAGESPEED_API_KEY`).
- `ai-referrals` reads the GA4 Data API with the service account: the sessions from AI assistants, their share, the sources, the landing pages and a weekly series. The config keys `seo-mcp.ga4.property_id` (`GA4_PROPERTY_ID`) and `seo-mcp.ai_referrals.sources`.
- `bing-search-performance`, `bing-crawl-issues` and `bing-inbound-links` read the site data of Bing Webmaster Tools with the existing API key. The config key `seo-mcp.bing.site_url` (`BING_SITE_URL`, default `app.url`).
- `site-audit` checks a slice of the sitemap pages for on-page SEO problems: render errors, noindex in the sitemap, canonical, title, description, H1, image alt, hreflang, broken internal links and internal redirects. It fetches the internal link targets over HTTP on the host of `app.url`. The config section `seo-mcp.site_audit`.
- The `seo-mcp:indexnow-notify` command. It sends the changed pages to IndexNow after it checks the key file. The config section `seo-mcp.indexnow` (`INDEXNOW_KEY`, `INDEXNOW_KEY_LOCATION`, `INDEXNOW_ENDPOINT`).

### Changed

- The `PageStatus` enum has the `Expired` case with the value `expired`. The `list-pages` tool accepts `expired` as the `status`.
- The keyword tools `keyword-ideas`, `bing-keyword-stats` and `google-autocomplete` accept the keys of `seo-mcp.markets` as the `language`. A keyword language does not need to be a site locale.
- `search-analytics` accepts the `searchAppearance` dimension and the `search_appearance` filter. It validates the dimensions. `searchAppearance` must be the only dimension, because Search Console does not combine it with other dimensions.
- `GoogleSearchConsoleService::listSitemaps()` also returns `type`, `is_sitemaps_index` and `contents`.
- `get-entry-source` is a reserved generic tool name. The duplicate-name check of the server counts it also when the tool is hidden. A project tool with this name now makes the server throw a `RuntimeException`.
- The package binds the default `LocaleProvider` after the app boots. Do not resolve `LocaleProvider` in the `boot()` method of a service provider.
- `page-speed-insights` returns `lighthouse_version`, `field_data` (the CrUX data for the URL and its origin) and `insights` (the Lighthouse 13 `*-insight` audits with a score below 90 and their `metric_savings`). Each item of `opportunities` also has `metric_savings`. The input schema did not change.

### Fixed

- `page-speed-insights` read only the legacy Lighthouse shape (`opportunity` audits and `overallSavingsMs`). On Lighthouse 13 it lost most advice and all savings. Now it reads the insights and `metricSavings`. The legacy fields are a fallback.
- The Statamic renderer did not reset the request-scoped state between renders. In `ai-readiness-check` sitemap mode, page N got the scoped instances (for example a JSON-LD collector) of page N-1. A check could pass by mistake. Now each render forgets the scoped instances and the configured singletons, and restores the instances from before after the render.

[Unreleased]: https://github.com/isap-ou/laravel-seo-mcp/compare/v1.3.0...HEAD
[1.3.0]: https://github.com/isap-ou/laravel-seo-mcp/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/isap-ou/laravel-seo-mcp/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/isap-ou/laravel-seo-mcp/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/isap-ou/laravel-seo-mcp/compare/v0.2.0...v1.0.0
[0.2.0]: https://github.com/isap-ou/laravel-seo-mcp/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/isap-ou/laravel-seo-mcp/releases/tag/v0.1.0
