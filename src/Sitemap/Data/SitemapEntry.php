<?php

namespace Isapp\SeoMcp\Sitemap\Data;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Page\Data\Alternate;
use Isapp\SeoMcp\Page\Data\PageRef;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * One URL in the sitemap.
 */
#[MapName(SnakeCaseMapper::class)]
class SitemapEntry extends Data
{
    /**
     * @param  array<int, Alternate>  $alternates
     * @param  PageRef|null  $ref  Null when the URL is not a page, for example a pagination URL.
     */
    public function __construct(
        public string $url,
        #[WithCast(DateTimeInterfaceCast::class, format: DATE_ATOM)]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\TH:i:s\Z', setTimeZone: 'UTC')]
        public ?CarbonImmutable $lastModified,
        public ?string $changeFrequency = null,
        public ?float $priority = null,
        #[DataCollectionOf(Alternate::class)]
        public array $alternates = [],
        public ?PageRef $ref = null,
    ) {}
}
