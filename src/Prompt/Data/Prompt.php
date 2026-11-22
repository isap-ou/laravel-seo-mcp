<?php

namespace Isapp\SeoMcp\Prompt\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithoutValidation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class Prompt extends Data
{
    public function __construct(
        public string $name,
        #[WithoutValidation]
        public string $text,
    ) {}
}
