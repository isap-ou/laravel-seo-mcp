<?php

namespace Isapp\SeoMcp\Content\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\ProhibitedUnless;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithoutValidation;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\BuiltinTypeCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class Block extends Data
{
    /**
     * @param  array<int, FaqItem>|null  $items  Only a block with the "faq" role has items.
     * @param  array<string, mixed>  $fields  The raw project data of the block. The output is a JSON object.
     * @param  array<int, MediaItem>  $media
     */
    public function __construct(
        public string $key,
        public int $position,
        public string $type,
        public BlockRole $role,
        public bool $visible,
        public ?string $heading,
        #[WithoutValidation]
        public string $text,
        #[RequiredIf('role', 'faq'), ProhibitedUnless('role', 'faq'), DataCollectionOf(FaqItem::class)]
        public ?array $items,
        #[WithoutValidation]
        #[WithCast(BuiltinTypeCast::class, 'array'), WithTransformer(JsonObjectTransformer::class)]
        public array $fields,
        #[DataCollectionOf(MediaItem::class)]
        public array $media,
    ) {}
}
