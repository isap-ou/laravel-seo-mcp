# Contracts and DTO reference

This file lists the five data contracts of `isapp/laravel-seo-mcp` and every DTO that they return.
It also lists the three contracts of the Statamic 6 driver and the contract API that the SEO MCP Hub calls.
This file is the source of the contract for the hub too. The hub does not install the package: it reads the JSON of the contract API.

## General rules

- Every DTO is a `spatie/laravel-data` `Data` class. Create it with `new` and named arguments.
- The JSON keys are in snake case. A `SnakeCaseMapper` maps each property name, for example `groupId` to `group_id`.
- A date property takes a `Carbon\CarbonImmutable`. The JSON value is UTC in the format `Y-m-d\TH:i:s\Z`, for example `2026-10-30T08:12:00Z`.
- `Data::from()` reads a date in the `DATE_ATOM` format, for example `2026-10-30T08:12:00+00:00`.
- The contract API and the test kit call `X::validate($dto->toArray())` as a check. The "Rule" column gives the rules of that check.
- "No rule" means that the property has `#[WithoutValidation]`. Any value of the PHP type passes, also `""` and `[]`.
- "Array, can be empty" means that the key must be in the payload. `toArray()` always gives the key.
- Each contract API route validates the DTOs that it returns: `RenderedHtml`, `SitemapEntry`, `PageListItem`, `PageContent` and `Market`.
- The test kit validates `SitemapEntry`, `PageContent`, `RenderedHtml`, `PromptSummary`, `Prompt` and, with `assertMarketsConfig()`, `Market`. It does not validate `PageListItem`.

## Contracts

| Contract | Method | Returns |
|---|---|---|
| `Isapp\SeoMcp\Sitemap\SitemapProvider` | `entries(): iterable` | `SitemapEntry` objects. |
| `Isapp\SeoMcp\Sitemap\SitemapProvider` | `url(): ?string` | The public absolute URL of the sitemap file that the site submits to search engines, or `null`. |
| `Isapp\SeoMcp\Content\ContentProvider` | `find(PageRef $ref): ?PageContent` | The page for the exact ref, or `null`. |
| `Isapp\SeoMcp\Content\ContentProvider` | `list(?string $locale = null, ?string $type = null, ?PageStatus $status = null): iterable` | `PageListItem` objects. A `null` filter does not filter. |
| `Isapp\SeoMcp\Html\HtmlRenderer` | `renderPage(PageRef $ref): ?RenderedHtml` | The HTML of the page, or `null`. |
| `Isapp\SeoMcp\Html\HtmlRenderer` | `renderUrl(string $url): ?RenderedHtml` | The HTML of a URL on this site, or `null`. |
| `Isapp\SeoMcp\Locale\LocaleProvider` | `locales(): array` | The site locales as a `list<string>`, for example `['en', 'nl']`. It is always bound. The default reads `seo-mcp.locales`. |
| `Isapp\SeoMcp\Prompt\PromptProvider` | `list(): iterable` | `PromptSummary` objects. It is always bound. The default reads the `*.md` files of `seo-mcp.prompts.path`. |
| `Isapp\SeoMcp\Prompt\PromptProvider` | `find(string $name): ?Prompt` | The prompt with this name, or `null`. |

An `iterable` can be an array or a generator. A generator can repeat keys.

## Statamic 6 driver contracts

On a Statamic 6 site, the driver binds `ContentProvider`, `HtmlRenderer` and `LocaleProvider`. It builds them from three driver contracts in `Isapp\SeoMcp\Statamic\Contracts`. The driver binds a default for each one with `bindIf`. A project binding wins.

`Entry` is `Statamic\Entries\Entry`.

| Contract | Method | Returns |
|---|---|---|
| `EntryLocaleResolver` | `locales(): array` | The site locales as a `list<string>`. The `LocaleProvider` of the driver returns this list. |
| `EntryLocaleResolver` | `locale(Entry $entry): string` | The locale of the entry. It is the `locale` of the page ref. |
| `EntryLocaleResolver` | `groupId(Entry $entry): string` | The id that all translations of the entry share. It is the `group_id` of the page. |
| `EntryLocaleResolver` | `translations(Entry $entry): iterable` | The other translations as `locale => Entry`, without the entry itself. The driver makes the alternates from them. |
| `EntryContentExtractor` | `summary(Entry $entry): string` | The `summary` of the page. `""` when the entry has none. |
| `EntryContentExtractor` | `blocks(Entry $entry): array` | The `blocks` of the page as a `list<Block>`, in page order. |
| `EntryContentExtractor` | `taxonomies(Entry $entry): array` | The `taxonomies` of the page as a `list<Taxonomy>`. |
| `EntryContentExtractor` | `extra(Entry $entry): array` | The `extra` values of the page as an `array<string, mixed>`. |
| `SeoResolver` | `seo(Entry $entry): PageSeo` | The `seo` values of the page. |

The defaults are in `Isapp\SeoMcp\Statamic\Defaults`:

| Contract | Default |
|---|---|
| `EntryLocaleResolver` | `SiteEntryLocaleResolver`. The locale is the language of the entry site. The group id is the id of the root entry. The translations are the root entry and its descendants. |
| `EntryContentExtractor` | `FieldtypeContentExtractor`. It reads the blueprint fields by fieldtype class, one level deep. `summary()` returns `""`. It gives no FAQ items. Extend it and override one method. |
| `SeoResolver` | `EmptySeoResolver`. It returns `new PageSeo()`. |

The no-fallback rule also applies to a driver part. Read a localizable field with `$entry->get()`. Read a field that is not localizable with `$entry->value()`. Do not use augmentation for text.

## Enums

`Isapp\SeoMcp\Page\Data\PageStatus` (JSON: the string value):

| Case | Value |
|---|---|
| `Published` | `published` |
| `Scheduled` | `scheduled` |
| `Expired` | `expired` |
| `Draft` | `draft` |

`Isapp\SeoMcp\Content\Data\BlockRole` (JSON: the string value):

| Case | Value |
|---|---|
| `Hero` | `hero` |
| `Intro` | `intro` |
| `Body` | `body` |
| `Features` | `features` |
| `Steps` | `steps` |
| `Faq` | `faq` |
| `Cta` | `cta` |
| `Form` | `form` |
| `Testimonials` | `testimonials` |
| `Pricing` | `pricing` |
| `Gallery` | `gallery` |
| `Related` | `related` |
| `Navigation` | `navigation` |
| `Other` | `other` |

`BlockRole::forType(string $type)` reads the `seo-mcp.roles` map. A map value can be a `BlockRole` case or its string value. A type that is not in the map gets `BlockRole::Other`. A value that is not a role throws `InvalidArgumentException`.

## PageRef

`Isapp\SeoMcp\Page\Data\PageRef` identifies one page in one locale.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `type` | `string` | `type` | Required string. The project page type, for example `page`. |
| `id` | `string` | `id` | Required string. The project id as a string. |
| `locale` | `string` | `locale` | Required string. Must be one of the site locales from `LocaleProvider`. |

## Alternate

`Isapp\SeoMcp\Page\Data\Alternate` is the URL of the same page in another locale.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `locale` | `string` | `locale` | Required string. |
| `url` | `string` | `url` | Required string. |
| `ref` | `?PageRef` | `ref` | Nullable. Default `null`. |

## SitemapEntry

`Isapp\SeoMcp\Sitemap\Data\SitemapEntry` is one URL in the sitemap.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `url` | `string` | `url` | Required string. |
| `lastModified` | `?CarbonImmutable` | `last_modified` | Nullable. No default: pass `null` when the date is unknown. |
| `changeFrequency` | `?string` | `change_frequency` | Nullable string. Default `null`. |
| `priority` | `?float` | `priority` | Nullable number. Default `null`. |
| `alternates` | `array<int, Alternate>` | `alternates` | Array, can be empty. Default `[]`. |
| `ref` | `?PageRef` | `ref` | Nullable. Default `null`. `null` when the URL is not a page, for example a pagination URL. |

`new SitemapEntry($url, $lastModified)` is valid.

Example JSON:

```json
{
    "url": "https://example.com/en/about",
    "last_modified": "2026-10-30T08:12:00Z",
    "change_frequency": "weekly",
    "priority": 0.5,
    "alternates": [
        {
            "locale": "nl",
            "url": "https://example.com/nl/over",
            "ref": {
                "type": "page",
                "id": "17",
                "locale": "nl"
            }
        }
    ],
    "ref": {
        "type": "page",
        "id": "17",
        "locale": "en"
    }
}
```

## PageListItem

`Isapp\SeoMcp\Content\Data\PageListItem` is the short form of a page in `ContentProvider::list()`.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `ref` | `PageRef` | `ref` | Required. |
| `groupId` | `string` | `group_id` | Required string. The same value for all translations of one page. |
| `url` | `?string` | `url` | Nullable string. `null` when the page has no URL yet. |
| `status` | `PageStatus` | `status` | Required. A `PageStatus` value. |
| `indexable` | `bool` | `indexable` | Required boolean. |
| `publishedAt` | `?CarbonImmutable` | `published_at` | Nullable. |
| `updatedAt` | `?CarbonImmutable` | `updated_at` | Nullable. |
| `alternates` | `array<int, Alternate>` | `alternates` | Array, can be empty. |

Example JSON:

```json
{
    "ref": {
        "type": "page",
        "id": "17",
        "locale": "en"
    },
    "group_id": "page-17",
    "url": "https://example.com/en/about",
    "status": "published",
    "indexable": true,
    "published_at": "2026-01-12T09:00:00Z",
    "updated_at": "2026-10-30T08:12:00Z",
    "alternates": [
        {
            "locale": "nl",
            "url": "https://example.com/nl/over",
            "ref": {
                "type": "page",
                "id": "17",
                "locale": "nl"
            }
        }
    ]
}
```

## PageContent

`Isapp\SeoMcp\Content\Data\PageContent` is one page in one locale. `ContentProvider::find()` returns it.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `ref` | `PageRef` | `ref` | Required. Must be the requested ref. |
| `groupId` | `string` | `group_id` | Required string. |
| `url` | `?string` | `url` | Nullable string. |
| `status` | `PageStatus` | `status` | Required. A `PageStatus` value. |
| `publishedAt` | `?CarbonImmutable` | `published_at` | Nullable. |
| `updatedAt` | `?CarbonImmutable` | `updated_at` | Nullable. |
| `title` | `string` | `title` | No rule. `""` when the translation is missing. |
| `summary` | `string` | `summary` | No rule. `""` when the translation is missing. |
| `seo` | `PageSeo` | `seo` | Required. |
| `taxonomies` | `array<int, Taxonomy>` | `taxonomies` | Array, can be empty. |
| `alternates` | `array<int, Alternate>` | `alternates` | Array, can be empty. |
| `blocks` | `array<int, Block>` | `blocks` | Array, can be empty. |
| `extra` | `array<string, mixed>` | `extra` | No rule. Default `[]`. The JSON value is an object. |

## PageSeo

`Isapp\SeoMcp\Content\Data\PageSeo` holds the SEO fields of a page.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `title` | `string` | `title` | No rule. Default `""`. |
| `description` | `string` | `description` | No rule. Default `""`. |
| `keywords` | `string` | `keywords` | No rule. Default `""`. |
| `canonical` | `?string` | `canonical` | Nullable string. Default `null`. |
| `robots` | `?string` | `robots` | Nullable string. Default `null`. |

## Taxonomy

`Isapp\SeoMcp\Content\Data\Taxonomy` is one taxonomy of a page with its terms.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `name` | `string` | `name` | Required string. |
| `terms` | `list<string>` | `terms` | No rule. `[]` is valid. |

## Block

`Isapp\SeoMcp\Content\Data\Block` is one content block of a page.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `key` | `string` | `key` | Required string. |
| `position` | `int` | `position` | Required number. |
| `type` | `string` | `type` | Required string. The project block type. |
| `role` | `BlockRole` | `role` | Required. A `BlockRole` value. |
| `visible` | `bool` | `visible` | Required boolean. |
| `heading` | `?string` | `heading` | Nullable string. |
| `text` | `string` | `text` | No rule. The plain text of the block. |
| `items` | `?array<int, FaqItem>` | `items` | Required when the role is `faq`: one or more items. Use `null` for every other role. |
| `fields` | `array<string, mixed>` | `fields` | No rule. The raw project data of the block. The JSON value is an object. |
| `media` | `array<int, MediaItem>` | `media` | Array, can be empty. |

## FaqItem

`Isapp\SeoMcp\Content\Data\FaqItem` is one question and its answer in a `faq` block.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `question` | `string` | `question` | No rule. `""` is valid. |
| `answer` | `string` | `answer` | No rule. `""` is valid. |

## MediaItem

`Isapp\SeoMcp\Content\Data\MediaItem` is one image or other media file of a block.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `url` | `string` | `url` | Required string. |
| `alt` | `string` | `alt` | No rule. Default `""`. |

## `extra` and `fields` are objects

`toArray()`, `toJson()` and the `get-page-content` output give `PageContent::$extra` and `Block::$fields` as objects. An empty array gives `{}`, not `[]`.

In `toArray()`, the two values are `stdClass` objects, not arrays. To read a value, use `data_get($page->toArray(), 'extra.subtitle')`, or read the property before `toArray()`. `$page->extra` and `$block->fields` are arrays.

`PageContent::from()` accepts both forms: an array and an object.

Example JSON of a `PageContent`:

```json
{
    "ref": {
        "type": "page",
        "id": "17",
        "locale": "en"
    },
    "group_id": "page-17",
    "url": "https://example.com/en/about",
    "status": "published",
    "published_at": "2026-01-12T09:00:00Z",
    "updated_at": "2026-10-30T08:12:00Z",
    "title": "About us",
    "summary": "Who we are and what we do.",
    "seo": {
        "title": "About us | Example",
        "description": "Who we are.",
        "keywords": "",
        "canonical": "https://example.com/en/about",
        "robots": null
    },
    "taxonomies": [
        {
            "name": "category",
            "terms": [
                "company"
            ]
        }
    ],
    "alternates": [
        {
            "locale": "nl",
            "url": "https://example.com/nl/over",
            "ref": {
                "type": "page",
                "id": "17",
                "locale": "nl"
            }
        }
    ],
    "blocks": [
        {
            "key": "hero-1",
            "position": 0,
            "type": "hero_banner",
            "role": "hero",
            "visible": true,
            "heading": "About us",
            "text": "We build websites.",
            "items": null,
            "fields": {
                "image_id": 42
            },
            "media": [
                {
                    "url": "https://example.com/img/team.jpg",
                    "alt": "Our team"
                }
            ]
        },
        {
            "key": "faq-1",
            "position": 1,
            "type": "faq_list",
            "role": "faq",
            "visible": true,
            "heading": "Questions",
            "text": "Where are you? In Tallinn.",
            "items": [
                {
                    "question": "Where are you?",
                    "answer": "In Tallinn."
                }
            ],
            "fields": {},
            "media": []
        }
    ],
    "extra": {}
}
```

## RenderedHtml

`Isapp\SeoMcp\Html\Data\RenderedHtml` is the full HTML that the project renders for one page or URL.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `ref` | `?PageRef` | `ref` | Nullable. `null` for `renderUrl()`. |
| `url` | `string` | `url` | Required string. |
| `status` | `PageStatus` | `status` | Required. A `PageStatus` value. |
| `statusCode` | `int` | `status_code` | Required number. |
| `renderedAt` | `CarbonImmutable` | `rendered_at` | Required. |
| `html` | `string` | `html` | String, can be empty (a redirect or an error page). The key must be present. |

`POST /seo-mcp/render` returns these keys. The hub tool `get-page-html` adds an `extracted` key with the SEO view of the HTML. It leaves out `html` unless the input has `raw: true`. To get the data without the HTML in your own code, use `$rendered->except('html')->toArray()`.

Example JSON:

```json
{
    "ref": {
        "type": "page",
        "id": "17",
        "locale": "en"
    },
    "url": "https://example.com/en/about",
    "status": "published",
    "status_code": 200,
    "rendered_at": "2026-10-30T08:12:00Z",
    "html": "<!doctype html><html lang=\"en\"><head><title>About us | Example</title></head><body><h1>About us</h1></body></html>"
}
```

## Market

`Isapp\SeoMcp\Market\Data\Market` is the keyword market of the site in one language. The package builds it from `seo-mcp.markets`: the array key is the language.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `language` | `string` | `language` | Required. Two or three lower case letters, for example `nl`. A key of a market that is not in this table is an error. |
| `countries` | `list<string>` | `countries` | Required list with one or more items. Each item matches `^[A-Z]{2}$`. |
| `googleAdsLanguage` | `?string` | `google_ads_language` | Nullable string. `null`: the hub uses the language. |
| `bingCountries` | `?list<string>` | `bing_countries` | Nullable list. Each item matches `^[A-Z]{2}$`. `null`: `countries`. |
| `autocompleteCountries` | `?list<string>` | `autocomplete_countries` | Same as `bing_countries`. |
| `dataforseoCountries` | `?list<string>` | `dataforseo_countries` | Same as `bing_countries`. |
| `autocompleteLanguage` | `?string` | `autocomplete_language` | Nullable string. `null`: the language. |
| `dataforseoLanguageCode` | `?string` | `dataforseo_language_code` | Nullable string. `null`: the language. |

## AiVisibilityProfile

`Isapp\SeoMcp\AiVisibility\Data\AiVisibilityProfile` is the AI visibility data of the site, from `seo-mcp.ai_visibility`.

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `brand` | `BrandProfile` | `brand` | `{"names": list<string>, "domains": list<string>, "profiles": list<string>, "description": ?string}`. The lists must be present and can be empty. `profiles` (1.3) is a list of absolute http(s) URLs. `description` (1.3) is a trimmed string of 300 characters at most, or `null`. |
| `competitors` | `list<BrandProfile>` | `competitors` | List, can be empty. A competitor has `profiles: []` and `description: null`: the config of a competitor takes only `names` and `domains`. |
| `prompts` | `list<VisibilityPrompt>` | `prompts` | List, can be empty. A `VisibilityPrompt` has `key` (string), `prompt` (filled string), `language` (nullable string) and `country` (nullable, `^[A-Z]{2}$`). |

An unknown key in `seo-mcp.ai_visibility`, in `brand`, in a competitor or in a prompt is an error: `project` gives 500.

## PromptSummary

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `name` | `string` | `name` | Required string. One name occurs one time only in `list()`. |
| `description` | `?string` | `description` | Nullable string. |

## Prompt

| Property | Type | JSON key | Rule |
|---|---|---|---|
| `name` | `string` | `name` | Required string. The name of the `find()` input. |
| `text` | `string` | `text` | No rule. The test kit checks that the text is not empty. |

## The contract API

The hub calls these routes over HTTPS. Each request has the header `X-SeoMcp-Token`. A missing or wrong token gets 401.
Each answer is JSON. An error answer has a `message` key.
Each answer has the headers `X-SeoMcp-Protocol` (`1.3`) and `Cache-Control: no-store, private`. An answer to a request with the right token also has `X-SeoMcp-Client-Version`. Too many requests from one client IP get 429 (`seo-mcp.rate_limit`, default 300 per minute).
The hub refuses an answer with another major protocol version.

| Method and path | Request body | Answer |
|---|---|---|
| `GET /seo-mcp/locales` | | `{"locales": ["en", "nl"]}` |
| `POST /seo-mcp/render` | `{"ref": {"type", "id", "locale"}}` or `{"url": "..."}`, not both | `RenderedHtml` with `html`. 404 when the renderer returns `null`. 422 for a URL that is not on `app.url` or a locale that is not a site locale. 501 without a bound `HtmlRenderer`. 500 for an invalid `RenderedHtml`. |
| `GET /seo-mcp/prompts` | | `{"prompts": [PromptSummary, ...]}` |
| `GET /seo-mcp/prompts/{name}` | | `Prompt`. 404 for an unknown name. |
| `POST /seo-mcp/render-batch` | `{"items": [{"ref": {...}} or {"url": "..."}, ...]}`, 1–20 items | `{"results": [...]}` in the order of the items. Each result is `{"status": 200, "page": RenderedHtml}` or `{"status": 404\|422\|500, "message": string}`. The rules of one item are the rules of `render`: an item error does not fail the call. A renderer exception gives status 500 with a fixed message. 422 for 0 or more than 20 items. 501 without a bound `HtmlRenderer`. |
| `POST /seo-mcp/link-status` | `{"urls": [string, ...]}`, 1–100 URLs | `{"results": [{"url": string, "status_code": ?int, "location": ?string, "message": ?string}, ...]}` in the order of the URLs. The HTTP kernel of the app handles a GET request of each URL as a visitor without cookies, with no network request and no session write. A URL that is not on `app.url` gets `message` and no `status_code`. |
| `GET /seo-mcp/sitemap?locale=&offset=&limit=` | | `{"total": int, "offset": int, "limit": int, "entries": [SitemapEntry, ...]}`. `limit` 1–1000 (default 200), `offset` 0 or more (default 0). With `locale`, only the entries whose `ref.locale` is the locale; `total` counts after the filter. 501 without a bound `SitemapProvider`. 500 for an invalid entry. |
| `GET /seo-mcp/pages?locale=&type=&status=&offset=&limit=` | | `{"total", "offset", "limit", "pages": [PageListItem, ...]}`. The paging of `sitemap`. 422 for a locale that is not a site locale or a status that is not a `PageStatus`. 501 without a bound `ContentProvider`. 500 for an invalid item. A caller finds the changed pages by `updated_at`. |
| `GET /seo-mcp/page?type=&id=&locale=` | | `PageContent`. 404 when `find()` returns `null`. 500 when the page has another ref or is invalid. 501 without a bound `ContentProvider`. |
| `GET /seo-mcp/entry-source?type=&id=&locale=` | | `{"ref": PageRef, "path": string, "source": string}`: the source of a Statamic entry, rebuilt from the entry data. `path` is relative to the project base path. 404 for an unknown entry. 501 without the Statamic driver. |
| `GET /seo-mcp/project` | | `{"sitemap_url": ?string, "markets": [Market, ...], "ai_visibility": AiVisibilityProfile}`. `sitemap_url` comes from `SitemapProvider::url()`, `null` without a bound `SitemapProvider`. 500 for an invalid market, a URL that is not absolute or invalid `seo-mcp.ai_visibility`. |

Version 1.1 added `render-batch`, `link-status`, `sitemap`, `pages`, `page`, `entry-source` and `project`. A 1.0 site connector answers them with a 404 from the framework, without `X-SeoMcp-Protocol`.

Version 1.2 added the IndexNow key file `GET /{key}.txt` at the site root: no prefix, no token check, the rate limit, `text/plain`, `Cache-Control: no-store, private`. The key is `hash_hmac('sha256', 'indexnow', SEO_MCP_TOKEN)` (64 lower case hex characters, `Isapp\SeoMcp\IndexNow\IndexNowKey`). The hub derives the same key. The route exists only when the token is set. It takes a key of 64 hex characters and answers only the key of the current token (404 for another key), so it works with a cached route file.

Version 1.3 added `profiles` and `description` to the brand of `GET /seo-mcp/project`. A 1.1 or 1.2 site connector does not send them. The hub uses the defaults (`[]` and `null`).
