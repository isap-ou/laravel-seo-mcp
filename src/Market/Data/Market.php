<?php

namespace Isapp\SeoMcp\Market\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The keyword market of the site in one language. The hub keyword tools (keyword-ideas, google-autocomplete,
 * bing-keyword-stats, related-questions) use it for this site.
 *
 * The countries are ISO 3166-1 alpha-2 codes in upper case. The first country is the default. Each override replaces
 * the countries or the language for one tool. Null means: use "countries" or "language". The hub finds the Google Ads
 * language and the geo targets in its own tables.
 */
#[MapName(SnakeCaseMapper::class)]
class Market extends Data
{
    /**
     * @param  string  $language  The "language" input of the keyword tools: two or three lower case letters, for example "nl".
     * @param  list<string>  $countries
     * @param  string|null  $googleAdsLanguage  The Google Ads language code for keyword-ideas. Null: the language.
     * @param  list<string>|null  $bingCountries
     * @param  list<string>|null  $autocompleteCountries
     * @param  list<string>|null  $dataforseoCountries
     */
    public function __construct(
        public string $language,
        public array $countries,
        public ?string $googleAdsLanguage = null,
        public ?array $bingCountries = null,
        public ?array $autocompleteCountries = null,
        public ?array $dataforseoCountries = null,
        public ?string $autocompleteLanguage = null,
        public ?string $dataforseoLanguageCode = null,
    ) {}

    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        $country = ['string', 'regex:/^[A-Z]{2}$/'];

        return [
            // The hub puts the language in the Bing market code ("nl-BE"), and it is the default Google Ads language.
            'language' => ['required', 'string', 'regex:/^[a-z]{2,3}$/'],
            'countries' => ['required', 'array', 'list', 'min:1'],
            'countries.*' => $country,
            'google_ads_language' => ['nullable', 'string', 'max:16'],
            'bing_countries' => ['nullable', 'array', 'list'],
            'bing_countries.*' => $country,
            'autocomplete_countries' => ['nullable', 'array', 'list'],
            'autocomplete_countries.*' => $country,
            'dataforseo_countries' => ['nullable', 'array', 'list'],
            'dataforseo_countries.*' => $country,
            'autocomplete_language' => ['nullable', 'string', 'max:16'],
            'dataforseo_language_code' => ['nullable', 'string', 'max:16'],
        ];
    }
}
