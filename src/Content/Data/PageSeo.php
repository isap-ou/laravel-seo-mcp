<?php

namespace Isapp\SeoMcp\Content\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithoutValidation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class PageSeo extends Data
{
    public function __construct(
        #[WithoutValidation]
        public string $title = '',
        #[WithoutValidation]
        public string $description = '',
        #[WithoutValidation]
        public string $keywords = '',
        public ?string $canonical = null,
        public ?string $robots = null,
    ) {}
}
