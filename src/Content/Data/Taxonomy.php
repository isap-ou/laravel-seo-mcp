<?php

namespace Isapp\SeoMcp\Content\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithoutValidation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class Taxonomy extends Data
{
    /**
     * @param  list<string>  $terms
     */
    public function __construct(
        public string $name,
        #[WithoutValidation]
        public array $terms,
    ) {}
}
