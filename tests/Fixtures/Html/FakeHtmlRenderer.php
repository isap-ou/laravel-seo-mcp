<?php

namespace Isapp\SeoMcp\Tests\Fixtures\Html;

use Carbon\CarbonImmutable;
use Isapp\SeoMcp\Html\Data\RenderedHtml;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;

/**
 * Renders tests/Fixtures/Html/page.html for the known pages and URLs, and null for all others.
 */
class FakeHtmlRenderer implements HtmlRenderer
{
    /**
     * @param  array<string, string>  $pages  The URL of each known page, keyed by "{type}/{id}/{locale}".
     */
    public function __construct(
        private array $pages = ['page/1/en' => 'https://example.test/en/page'],
    ) {}

    public function renderPage(PageRef $ref): ?RenderedHtml
    {
        $url = $this->pages["{$ref->type}/{$ref->id}/{$ref->locale}"] ?? null;

        return $url === null ? null : $this->rendered($ref, $url);
    }

    public function renderUrl(string $url): ?RenderedHtml
    {
        return \in_array($url, $this->pages, true) ? $this->rendered(null, $url) : null;
    }

    private function rendered(?PageRef $ref, string $url): RenderedHtml
    {
        return new RenderedHtml(
            ref: $ref,
            url: $url,
            status: PageStatus::Published,
            statusCode: 200,
            renderedAt: CarbonImmutable::parse('2026-11-05T10:00:00Z'),
            html: (string) file_get_contents(__DIR__.'/page.html'),
        );
    }
}
