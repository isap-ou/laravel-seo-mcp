# AGENTS.md

This file is for people and AI agents who develop `isapp/laravel-seo-mcp`.
For the use of the package in a project, read `README.md`.

## Purpose

The package is the site connector of the SEO MCP Hub (`seo.isap.dev`). The hub has the MCP server and all SEO tools.
The hub reads the site data of a project through the read-only contract API of this package at `/seo-mcp`.
The hub sends the token of `seo-mcp.token` (`SEO_MCP_TOKEN`) in the `X-SeoMcp-Token` header.
The package has five data contracts. The project supplies its sitemap, content and HTML through `SitemapProvider`, `ContentProvider` and `HtmlRenderer`.
`LocaleProvider` gives the site locales and `PromptProvider` gives the project prompts. Both are always bound. The defaults are `ConfigLocaleProvider` and `DirectoryPromptProvider`.
On a Statamic 6 site, the Statamic driver in `src/Statamic` binds the contracts. A project binding wins.
The package has no MCP server, no tools, no commands and no keys of external services.
The package has no project-specific code and no project-specific defaults.

## Layout

The package groups the code by domain. The namespace follows the path: `src/Content/Data` is `Isapp\SeoMcp\Content\Data`.

| Path | Content |
|---|---|
| `src/SeoMcpServiceProvider.php` | The config and the contract routes (only with a token). After the app boots, it turns on the Statamic driver and binds the default `LocaleProvider` and `PromptProvider`. |
| `routes/contract.php` | The contract API routes. |
| `src/Http/Middleware` | `AddProtocolHeaders` (JSON request, protocol headers, `no-store`) and `VerifyHubToken` (the token check). |
| `src/Http/Controllers` | `LocalesController`, `RenderController`, `PromptController`, `SitemapController`, `PageController`, `EntrySourceController` and `ProjectController`. `src/Http/Concerns/PagesResults` is the paging of the list routes. |
| `src/Page/Data` | `PageRef`, `PageStatus`, `Alternate`. |
| `src/Locale` | `LocaleProvider` and its default `ConfigLocaleProvider`. |
| `src/Sitemap` | `SitemapProvider` and `SitemapEntry`. |
| `src/Content` | `ContentProvider` and the content DTOs. |
| `src/Html` | `HtmlRenderer` and `RenderedHtml`. |
| `src/AiVisibility` | `ConfigAiVisibility` (reads `seo-mcp.ai_visibility`) and the DTOs `AiVisibilityProfile`, `BrandProfile` and `VisibilityPrompt`. |
| `src/Links` | `LinkStatusChecker` (the status of URLs through the HTTP kernel of the app) and `LinkStatus`. |
| `src/Market` | `ConfigMarkets` (reads `seo-mcp.markets`) and the DTO `Market`. |
| `src/Prompt` | `PromptProvider`, its default `DirectoryPromptProvider` and the DTOs `PromptSummary` and `Prompt`. |
| `src/Support` | `SiteUrl` (the URLs of this site). |
| `src/Testing` | The contract test kit `AssertsSeoMcpContracts`. |
| `src/Statamic` | The Statamic 6 driver: `StatamicDriver` (activation and bindings), `StatamicContentProvider`, `StatamicHtmlRenderer`, `StatamicLocaleProvider`. |
| `src/Statamic/Contracts` | The driver contracts `EntryLocaleResolver`, `EntryContentExtractor` and `SeoResolver`. |
| `src/Statamic/Defaults` | The driver defaults `SiteEntryLocaleResolver`, `FieldtypeContentExtractor` and `EmptySeoResolver`. |
| `src/Statamic/Sitemap` | The adapters for `pecotamic/sitemap` and `mitydigital/sitemapamic`, and `SitemapUrlMapper`. |
| `src/Statamic/Support` | `EntryFinder` (entry and ref mapping), `FieldText` (plain text of a field), `CurrentSite` (raw current site), `FreshInstances` (new scoped instances for each render). |
| `config/seo-mcp.php` | The package config. |
| `resources/boost` | The Laravel Boost guideline and the `seo-mcp-development` skill. `references/contracts.md` is the contract reference for the projects and the hub. |
| `tests/Unit/<Domain>`, `tests/Feature/<Domain>`, `tests/Fixtures/<Domain>` | The tests and fixtures. They use the same domains as `src`. |
| `tests/Statamic` | The Statamic driver tests: the `Statamic` PHPUnit suite. `StatamicTestCase` boots Statamic 6 on the flat-file fixture app. |
| `tests/Fixtures/Statamic` | The fixture app: content, blueprints, views and the `SuffixLocaleResolver` project binding. |

## Rules

- **DTOs.** The DTOs are `spatie/laravel-data` `Data` classes. Use the library features: mappers, casts, transformers, `DataCollectionOf`, validation attributes, `validate()` and `except()`. Write as little custom serialisation or validation code as possible.
- **`validate()` is a check only.** Call `X::validate($dto->toArray())` to check a DTO. Serialise `$dto->toArray()`, not the `validate()` result. The result drops the `#[WithoutValidation]` keys.
- **The contract is public.** The hub reads the JSON of the contract API. A change of a route, a DTO property, a JSON key or an answer status is a change of the contract. Update `references/contracts.md` with it. A breaking change needs a new major protocol version in `AddProtocolHeaders::PROTOCOL` and a new major package version.
- **Exceptions.** An exception class has no custom static methods and no constants. Build the message where you throw the exception.
- **Iterables.** A contract result can be a generator with repeated keys. Read it with `foreach` or `iterator_to_array($it, false)`. Never use `collect($it)` or `iterator_to_array($it)` with keys. Repeated keys silently drop items.
- **PHP 8.3.** The floor is PHP 8.3. Do not use PHP 8.4+ syntax: no property hooks, no asymmetric visibility, no `new Foo()->bar()` without parentheses, no `array_find()`. The tests must parse on PHP 8.3.
- **No project defaults.** Do not add a default that belongs to one project. Examples are a project domain or a fixed list of locales.
- **Contracts, not structure config.** The package gives correct contracts. The project adapts to them: it binds its own implementation. Do not add config or code for the data structure of one site. Each special case makes the package harder to change. An adapter for a vendor package is allowed, because it is not project code.
- **The Statamic driver follows the same rule.** The driver code and config never name a set handle, a field handle or a collection name of one site. A site adapts through its own `EntryLocaleResolver`, `EntryContentExtractor` or `SeoResolver`. The sitemap adapters are vendor adapters.
- **Statamic is optional.** `statamic/cms` is `require-dev` and `suggest` only. The sitemap addons are `require-dev` only. A project without Statamic must load no `Statamic\` class. The driver binds each part with `bindIf` in the `booted` callback. Thus a project binding wins.
- **Statamic text reads.** Read a localizable field with `$entry->get()`. Read a field that is not localizable with `$entry->value()`. Never use augmentation for text. Augmentation falls back to the origin.
- **No trace from a render.** The Statamic render does not run the `statamic.web` middleware. It writes no static cache and uses no live preview token. It restores all state that it changes.
- **No locale fallback.** A missing translated value is `""`.
- **Read-only API.** The contract API never changes data and never returns `.env` values, config or user data. Its routes are not in the `web` group.
- **Names from the hub are input.** A name or a URL from a request never becomes a file path. `DirectoryPromptProvider` selects a listed file by its name. `RenderController` checks a URL with `SiteUrl::normalize()`.
- **Documentation.** Write docs and code comments in Simplified Technical English. One idea in each sentence. Use the active voice. Keep sentences short.

## Commands

```bash
composer test           # vendor/bin/phpunit
composer analyse        # vendor/bin/phpstan analyse
composer format         # vendor/bin/pint
composer format:check   # vendor/bin/pint --test
```

The package test case calls `Http::preventStrayRequests()`. A test must fake every request of the Laravel HTTP client.

## Releases

- The package uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html). A version is an annotated git tag `vX.Y.Z`. `composer.json` has no `version` key.
- From 1.0.0, a breaking change needs a major version. Owner exception (2026-11-23): version 1.1.0 adds the method
  `SitemapProvider::url()` as a minor version, because isapp.be was the only project with its own `SitemapProvider`.
  Owner exception (2026-12-08): version 1.4.0 raises the PHP floor from 8.2 to 8.3 as a minor version.
  Sitemapamic 4 uses PHP 8.3 syntax. Composer does not install 1.4.0 on PHP 8.2, so such a project stays on 1.3.
  These changes are breaking:
  - a change of a contract method or a DTO property;
  - a contract API route, a request key or an answer key that is removed, renamed or changes its meaning;
  - a config key or an env variable that is removed or renamed;
  - a higher floor for PHP or Laravel.
- Each PR with a change that users can see adds a line to `## [Unreleased]` in `CHANGELOG.md`.
- The projects install the package from the public GitHub repository as a VCS repository. There is no Packagist release.

Make a release in this order:

1. Make a branch `chore/release-X.Y.Z` from `main`.
2. In `CHANGELOG.md`, rename the `[Unreleased]` entries to `## [X.Y.Z] - YYYY-MM-DD`. Add a new empty `## [Unreleased]` above it. Update the links at the end: `[Unreleased]` compares `vX.Y.Z...HEAD`, and `[X.Y.Z]` compares the previous tag with `vX.Y.Z`.
3. Open the PR `chore(release): vX.Y.Z`. Merge it with squash when CI is green.
4. Wait for green CI on the merge commit in `main`.
5. Tag the merge commit: `git tag -a vX.Y.Z -m "vX.Y.Z" <merge commit>`, then `git push origin vX.Y.Z`.
6. Create the GitHub release `vX.Y.Z` from the tag. The notes are the `[X.Y.Z]` section of `CHANGELOG.md`.

Never move or delete a tag after the push. A wrong release gets a new patch version.
Make a tag or a release only on an explicit request from the user.

## Git

Never commit or push without an explicit request from the user.
Leave the changes in the working tree for review.
