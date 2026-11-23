<?php

namespace Isapp\SeoMcp\AiVisibility\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The AI visibility data of the site ("seo-mcp.ai_visibility"): the brand, the competitors and the prompt portfolio.
 * The hub reads it at each call (GET /seo-mcp/project) and does not store it. The hub stores only the results of the
 * runs.
 */
class AiVisibilityProfile extends Data
{
    /**
     * @param  list<BrandProfile>  $competitors
     * @param  list<VisibilityPrompt>  $prompts
     */
    public function __construct(
        public BrandProfile $brand,
        #[DataCollectionOf(BrandProfile::class)]
        public array $competitors = [],
        #[DataCollectionOf(VisibilityPrompt::class)]
        public array $prompts = [],
    ) {}

    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'competitors' => ['present', 'array', 'list'],
            'prompts' => ['present', 'array', 'list'],
        ];
    }
}
