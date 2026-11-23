<?php

namespace Isapp\SeoMcp\Links\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The answer of this app to a GET request of one URL of this site: the HTTP status code and, for a redirect, the
 * Location header. "message" says why the package has no status code, for example a URL on another site.
 */
#[MapName(SnakeCaseMapper::class)]
class LinkStatus extends Data
{
    public function __construct(
        public string $url,
        public ?int $statusCode = null,
        public ?string $location = null,
        public ?string $message = null,
    ) {}
}
