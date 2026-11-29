<?php

namespace Isapp\SeoMcp\AiVisibility\Data;

use Spatie\LaravelData\Data;

/**
 * The names and the domains of the brand of the site, or of one competitor. The hub finds them in the answers of AI
 * engines: a name as a whole word, a domain in the text or in a cited URL.
 *
 * Only the brand of the site has "profiles" and "description" (version 1.3). "profiles" are the official profile URLs
 * of the brand, the "sameAs" list of its Organization JSON-LD. "description" is one or two sentences about the brand.
 * The hub never sends them to an AI engine with a prompt.
 */
class BrandProfile extends Data
{
    /**
     * @param  list<string>  $names  For example "ISAPP".
     * @param  list<string>  $domains  For example "isapp.be". A subdomain counts too.
     * @param  list<string>  $profiles  For example "https://www.linkedin.com/company/isapp".
     * @param  string|null  $description  For example "Web agency in Ghent that builds Laravel sites."
     */
    public function __construct(
        public array $names = [],
        public array $domains = [],
        public array $profiles = [],
        public ?string $description = null,
    ) {}

    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'names' => ['present', 'array', 'list'],
            'names.*' => ['string', 'filled'],
            'domains' => ['present', 'array', 'list'],
            'domains.*' => ['string', 'filled'],
            'profiles' => ['present', 'array', 'list'],
            'profiles.*' => ['string', 'filled'],
            'description' => ['nullable', 'string', 'max:300'],
        ];
    }
}
