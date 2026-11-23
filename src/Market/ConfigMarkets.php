<?php

namespace Isapp\SeoMcp\Market;

use Illuminate\Validation\ValidationException;
use Isapp\SeoMcp\Market\Data\Market;

/**
 * Reads the keyword markets of the site from "seo-mcp.markets". The key of each market is its language.
 */
class ConfigMarkets
{
    /**
     * The markets in the order of the config. An empty config gives an empty list: the hub then uses its own markets.
     *
     * @return list<Market>
     *
     * @throws ValidationException When a market is not valid. The message names the language.
     */
    public function markets(): array
    {
        $config = config('seo-mcp.markets') ?? [];

        if (! \is_array($config)) {
            throw ValidationException::withMessages(['markets' => 'seo-mcp.markets must be an array with the language as the key.']);
        }

        $markets = [];

        foreach ($config as $language => $settings) {
            if (! \is_string($language) || ! \is_array($settings)) {
                throw ValidationException::withMessages(['markets' => 'seo-mcp.markets must be an array with the language as the key and the market settings as the value.']);
            }

            $unknown = array_diff(array_keys($settings), ['countries', 'google_ads_language', 'bing_countries', 'autocomplete_countries', 'dataforseo_countries', 'autocomplete_language', 'dataforseo_language_code']);

            // laravel-data drops an unknown key. A typo of an override would then use the default without a word.
            if ($unknown !== []) {
                throw ValidationException::withMessages(['markets' => "Market \"{$language}\": the key \"".implode('", "', $unknown).'" is unknown.']);
            }

            $payload = ['language' => $language, ...$settings];

            try {
                Market::validate($payload);
            } catch (ValidationException $e) {
                $errors = array_map(fn (array $messages): array => array_map(fn (string $message): string => "Market \"{$language}\": {$message}", $messages), $e->errors());

                throw ValidationException::withMessages($errors);
            }

            $markets[] = Market::from($payload);
        }

        return $markets;
    }
}
