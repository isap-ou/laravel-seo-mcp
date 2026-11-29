<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Hub token
    |--------------------------------------------------------------------------
    |
    | The SEO MCP Hub sends this token in the X-SeoMcp-Token header of each
    | request. Copy it from the "Site connector" item of the site page in the hub.
    | Without a token, the package registers no contract routes.
    |
    */

    'token' => env('SEO_MCP_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Rate limit
    |--------------------------------------------------------------------------
    |
    | The largest number of contract API requests in one minute from one
    | client IP. The limit also counts requests with a wrong token, so a token
    | cannot be guessed. The hub needs few requests: keep the default.
    |
    */

    'rate_limit' => (int) env('SEO_MCP_RATE_LIMIT', 300),

    /*
    |--------------------------------------------------------------------------
    | Locales
    |--------------------------------------------------------------------------
    |
    | The site locales. The default ConfigLocaleProvider returns them.
    | The Statamic driver reads the locales from the Statamic sites instead.
    |
    */

    'locales' => ['en'],

    /*
    |--------------------------------------------------------------------------
    | Keyword markets
    |--------------------------------------------------------------------------
    |
    | The keyword markets of the site. The hub keyword tools (keyword-ideas,
    | google-autocomplete, bing-keyword-stats, related-questions) use them for
    | this site. Without markets, the hub uses its own markets.
    |
    | The key is the language: the "language" input of the keyword tools.
    | "countries" are ISO 3166-1 alpha-2 codes in upper case. The first country
    | is the default. The other keys are optional overrides for one tool:
    | "google_ads_language" (a Google Ads language code, default: the language),
    | "bing_countries", "autocomplete_countries", "dataforseo_countries",
    | "autocomplete_language" and "dataforseo_language_code".
    |
    | Example:
    |
    | 'nl' => [
    |     'countries' => ['BE', 'NL'],
    | ],
    |
    */

    'markets' => [],

    /*
    |--------------------------------------------------------------------------
    | AI visibility
    |--------------------------------------------------------------------------
    |
    | The AI visibility tools of the hub (ai-visibility-check,
    | ai-visibility-report and the weekly ai-visibility-run) use this data.
    | The hub sends the prompts to OpenAI and Perplexity with web search and
    | finds the brand and the competitors in the answers. The hub stores the
    | results of the runs, not this data.
    |
    | "brand" and each entry of "competitors" have "names" and "domains". A
    | name counts as a whole word. A domain also counts for its subdomains.
    | Put the other spellings of the brand in "names" too.
    | Only "brand" has "profiles" and "description" (optional). "profiles"
    | are the official profile URLs of the brand (the "sameAs" list of its
    | Organization JSON-LD): ai-readiness-check compares them with the home
    | page. "description" is one or two sentences (300 characters at most):
    | it helps the hub tell the brand from another company with the same
    | name. The hub never sends them to an AI engine with a prompt.
    | "prompts" are buying questions. The key of a prompt is its name in the
    | reports. "country" (ISO 3166-1 alpha-2) is the user location for the AI
    | engines. "language" is a label of the report only.
    |
    | Example:
    |
    | 'brand' => [
    |     'names' => ['ISAPP'],
    |     'domains' => ['isapp.be'],
    |     'profiles' => ['https://www.linkedin.com/company/isapp'],
    |     'description' => 'Web agency in Ghent that builds Laravel sites.',
    | ],
    | 'competitors' => [['names' => ['Other Agency'], 'domains' => ['other.be']]],
    | 'prompts' => [
    |     'web-agency-nl' => ['prompt' => 'Welk webbureau in Gent maakt een Laravel-site?', 'language' => 'nl', 'country' => 'BE'],
    | ],
    |
    */

    'ai_visibility' => [
        'brand' => ['names' => [], 'domains' => [], 'profiles' => [], 'description' => null],
        'competitors' => [],
        'prompts' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Prompts
    |--------------------------------------------------------------------------
    |
    | The default DirectoryPromptProvider reads each "*.md" file in this
    | directory as one prompt. The file name without ".md" is the prompt name.
    |
    */

    'prompts' => [
        'path' => resource_path('seo-mcp/prompts'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Statamic HTML render
    |--------------------------------------------------------------------------
    |
    | The Statamic driver renders entries in this PHP process. One request
    | can render many pages. Before each render, the renderer forgets the
    | scoped instances of the container. Bind a page accumulator with
    | $app->scoped(), and the renderer resets it for you.
    |
    | A singleton that keeps page state, for example a meta tag builder,
    | is not scoped. Put its container abstract in "forget_instances".
    | Example for artesaos/seotools: 'seotools.metatags', 'seotools.opengraph',
    | 'seotools.twitter', 'seotools.json-ld', 'seotools.json-ld-multi', 'seotools'.
    | After the render, the instances from before come back.
    |
    */

    'statamic' => [
        'render' => [
            'forget_instances' => [],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    |
    | This map gives the role for each project content type ("type" => "role").
    |
    */

    'roles' => [],

];
