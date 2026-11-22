<?php

namespace Isapp\SeoMcp\Html;

use Isapp\SeoMcp\Html\Data\RenderedHtml;
use Isapp\SeoMcp\Page\Data\PageRef;

interface HtmlRenderer
{
    /**
     * Render the full HTML of a page, or return null when the project does not render it.
     */
    public function renderPage(PageRef $ref): ?RenderedHtml;

    /**
     * Render the full HTML of a URL on the project's own host, or return null when the project does not render it.
     */
    public function renderUrl(string $url): ?RenderedHtml;
}
