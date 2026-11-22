<?php

namespace Isapp\SeoMcp\Content\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithoutValidation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class FaqItem extends Data
{
    public function __construct(
        #[WithoutValidation]
        public string $question,
        #[WithoutValidation]
        public string $answer,
    ) {}
}
