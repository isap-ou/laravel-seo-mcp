<?php

namespace Isapp\SeoMcp\Page\Data;

use Illuminate\Validation\Rule;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\MergeValidationRules;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
#[MergeValidationRules]
class PageRef extends Data
{
    public function __construct(
        public string $type,
        public string $id,
        public string $locale,
    ) {}

    /**
     * The locale must be one of the site locales from LocaleProvider.
     * MergeValidationRules keeps the inferred "required" and "string" rules.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'locale' => [Rule::in(app(LocaleProvider::class)->locales())],
        ];
    }
}
