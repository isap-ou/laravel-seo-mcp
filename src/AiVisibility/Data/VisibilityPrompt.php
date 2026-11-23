<?php

namespace Isapp\SeoMcp\AiVisibility\Data;

use Spatie\LaravelData\Data;

/**
 * One buying question of the AI visibility portfolio. "key" is the key in "seo-mcp.ai_visibility.prompts". "country"
 * (ISO 3166-1 alpha-2, upper case) is the user location that the hub sends to the AI engines. "language" is a label:
 * the hub stores it with each run, and the engines do not get it.
 */
class VisibilityPrompt extends Data
{
    public function __construct(
        public string $key,
        public string $prompt,
        public ?string $language = null,
        public ?string $country = null,
    ) {}

    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            // The hub stores the key in a column of 255 characters and the prompt in a TEXT column (64 KB).
            'key' => ['required', 'string', 'max:255'],
            'prompt' => ['required', 'string', 'filled', 'max:10000'],
            // The hub stores the label in a column of 35 characters.
            'language' => ['nullable', 'string', 'max:35'],
            'country' => ['nullable', 'string', 'regex:/^[A-Z]{2}$/'],
        ];
    }
}
