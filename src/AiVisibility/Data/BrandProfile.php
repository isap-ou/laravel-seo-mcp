<?php

namespace Isapp\SeoMcp\AiVisibility\Data;

use Spatie\LaravelData\Data;

/**
 * The names and the domains of the brand of the site, or of one competitor. The hub finds them in the answers of AI
 * engines: a name as a whole word, a domain in the text or in a cited URL.
 */
class BrandProfile extends Data
{
    /**
     * @param  list<string>  $names  For example "ISAPP".
     * @param  list<string>  $domains  For example "isapp.be". A subdomain counts too.
     */
    public function __construct(
        public array $names = [],
        public array $domains = [],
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
        ];
    }
}
