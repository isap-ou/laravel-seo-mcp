<?php

namespace Isapp\SeoMcp\Html\Data;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * The full HTML that the project renders for one page or URL.
 * To get the data without the HTML, use `$rendered->except('html')->toArray()`.
 */
#[MapName(SnakeCaseMapper::class)]
class RenderedHtml extends Data
{
    /**
     * @param  PageRef|null  $ref  Null for HtmlRenderer::renderUrl().
     */
    public function __construct(
        public ?PageRef $ref,
        public string $url,
        public PageStatus $status,
        public int $statusCode,
        #[WithCast(DateTimeInterfaceCast::class, format: DATE_ATOM)]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\TH:i:s\Z', setTimeZone: 'UTC')]
        public CarbonImmutable $renderedAt,
        public string $html,
    ) {}

    /**
     * A redirect or an error page can have an empty body. laravel-data infers "required" for a string, and "required"
     * refuses "". The HTML must only be in the result.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return ['html' => ['present', 'string']];
    }
}
