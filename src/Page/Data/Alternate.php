<?php

namespace Isapp\SeoMcp\Page\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class Alternate extends Data
{
    public function __construct(
        public string $locale,
        public string $url,
        public ?PageRef $ref = null,
    ) {}
}
