<?php

namespace Isapp\SeoMcp\Content\Data;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Page\Data\Alternate;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithoutValidation;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\BuiltinTypeCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * One page in one locale.
 */
#[MapName(SnakeCaseMapper::class)]
class PageContent extends Data
{
    /**
     * @param  array<int, Taxonomy>  $taxonomies
     * @param  array<int, Alternate>  $alternates
     * @param  array<int, Block>  $blocks
     * @param  array<string, mixed>  $extra  The output is a JSON object.
     */
    public function __construct(
        public PageRef $ref,
        public string $groupId,
        public ?string $url,
        public PageStatus $status,
        #[WithCast(DateTimeInterfaceCast::class, format: DATE_ATOM)]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\TH:i:s\Z', setTimeZone: 'UTC')]
        public ?CarbonImmutable $publishedAt,
        #[WithCast(DateTimeInterfaceCast::class, format: DATE_ATOM)]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\TH:i:s\Z', setTimeZone: 'UTC')]
        public ?CarbonImmutable $updatedAt,
        #[WithoutValidation]
        public string $title,
        #[WithoutValidation]
        public string $summary,
        public PageSeo $seo,
        #[DataCollectionOf(Taxonomy::class)]
        public array $taxonomies,
        #[DataCollectionOf(Alternate::class)]
        public array $alternates,
        #[DataCollectionOf(Block::class)]
        public array $blocks,
        #[WithoutValidation]
        #[WithCast(BuiltinTypeCast::class, 'array'), WithTransformer(JsonObjectTransformer::class)]
        public array $extra = [],
    ) {}
}
