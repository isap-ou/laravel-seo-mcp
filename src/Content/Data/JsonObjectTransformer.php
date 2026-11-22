<?php

namespace Isapp\SeoMcp\Content\Data;

use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * Gives an array property as an object. json_encode() then writes an empty array as "{}", not "[]".
 */
class JsonObjectTransformer implements Transformer
{
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): object
    {
        return (object) $value;
    }
}
