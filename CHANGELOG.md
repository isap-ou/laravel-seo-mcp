# Changelog

All notable changes to `isapp/laravel-seo-mcp` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
This project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.4.0] - 2026-12-08

Version 1.4 supports Sitemapamic 4 and needs PHP 8.3 or higher. A project on PHP 8.2 stays on 1.3.

### Added

- Support for `mitydigital/sitemapamic` 4. The adapter reads the sources of the addon in the same way as the addon sitemap builder. Version 3.5 stays supported.

### Fixed

- A Sitemapamic URL without `lastmod` gives `lastModified = null`. Before, it gave the current time.

### Changed

- The package needs PHP 8.3 or higher. PHP 8.2 is not supported. Sitemapamic 4 uses PHP 8.3 syntax. A project on PHP 8.2 stays on 1.3.
- The GitHub repository is public. Composer needs no GitHub token to install the package. The `vcs` repository entry in `composer.json` stays, because the package is not on Packagist.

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
- The config key `seo-mcp.ai_visibility` (brand, competitors, prompts) with the DTO `AiVisibilityProfile`. `GET project` gives it to the AI visibility tools of the hub. The test kit method `assertAiVisibilityConfig()` checks it. An unknown key gives 500 on `project`.
- The test kit method `assertMarketsConfig()`. `assertSitemapContract()` also checks `url()`.

### Changed

- `RenderedHtml::html` can be empty: a redirect or an error page can have no body. The check needs only the key.
- **Breaking for a project with its own `SitemapProvider`:** the contract has the new method `url()`. Add it before the update. The owner releases this as a minor version: no other project had its own `SitemapProvider` at the release.

## [1.0.0] - 2026-11-22

The first release. The package is the site connector of the SEO MCP Hub. The hub has the MCP server and all tools.
The project keeps only its data.

### Added

- The data contracts `SitemapProvider`, `ContentProvider` and `HtmlRenderer` with their DTOs. The project implements them.
- The `LocaleProvider` contract. It is always bound. The default `ConfigLocaleProvider` reads `seo-mcp.locales`.
- A Statamic 6 driver. It activates by itself when `statamic/cms` 6 is installed and its service provider is loaded. It binds `ContentProvider`, `HtmlRenderer` and `LocaleProvider` with `bindIf`. A project binding wins.
- The Statamic driver contracts `EntryLocaleResolver`, `EntryContentExtractor` and `SeoResolver`, with the defaults `SiteEntryLocaleResolver`, `FieldtypeContentExtractor` and `EmptySeoResolver`.
- Sitemap adapters for `pecotamic/sitemap` and `mitydigital/sitemapamic`. The driver binds the adapter when exactly one of the two addons is installed.
- The config key `seo-mcp.statamic.render.forget_instances`. It names the singletons that the Statamic renderer resets before each render.
- A contract test kit: the `AssertsSeoMcpContracts` trait.
- Laravel Boost resources: a guideline and the `seo-mcp-development` skill.
- The contract API at `/seo-mcp`: `GET locales`, `POST render`, `GET prompts` and `GET prompts/{name}`. The hub calls it with the token of the new env variable `SEO_MCP_TOKEN` (config `seo-mcp.token`) in the `X-SeoMcp-Token` header. Without a token, the package registers no routes.
- The headers `X-SeoMcp-Protocol` (`1.0`) and `Cache-Control: no-store, private` on each contract API answer, and `X-SeoMcp-Client-Version` on each answer to a request with the right token.
- A rate limit on the contract API: `seo-mcp.rate_limit` (`SEO_MCP_RATE_LIMIT`, default 300) requests per minute and client IP. It also counts requests with a wrong token.
- The `PromptProvider` contract with the DTOs `PromptSummary` and `Prompt`. The default `DirectoryPromptProvider` reads the `*.md` files of `seo-mcp.prompts.path` (default `resources/seo-mcp/prompts`).
- The test kit method `assertPromptContract()`.

[Unreleased]: https://github.com/isap-ou/laravel-seo-mcp/compare/v1.4.0...HEAD
[1.4.0]: https://github.com/isap-ou/laravel-seo-mcp/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/isap-ou/laravel-seo-mcp/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/isap-ou/laravel-seo-mcp/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/isap-ou/laravel-seo-mcp/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/isap-ou/laravel-seo-mcp/releases/tag/v1.0.0
