<?php

namespace Isapp\SeoMcp\Content\Data;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Page\Data\Alternate;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * The short form of a page in the page list.
 */
#[MapName(SnakeCaseMapper::class)]
class PageListItem extends Data
{
    /**
     * @param  string|null  $url  Null when the page has no URL yet.
     * @param  array<int, Alternate>  $alternates
     */
    public function __construct(
        public PageRef $ref,
        public string $groupId,
        public ?string $url,
        public PageStatus $status,
        public bool $indexable,
        #[WithCast(DateTimeInterfaceCast::class, format: DATE_ATOM)]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\TH:i:s\Z', setTimeZone: 'UTC')]
        public ?CarbonImmutable $publishedAt,
        #[WithCast(DateTimeInterfaceCast::class, format: DATE_ATOM)]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\TH:i:s\Z', setTimeZone: 'UTC')]
        public ?CarbonImmutable $updatedAt,
        #[DataCollectionOf(Alternate::class)]
        public array $alternates,
    ) {}
}
