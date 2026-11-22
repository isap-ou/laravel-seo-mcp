<?php

namespace Isapp\SeoMcp\Tests\Fixtures\Html;

use Closure;
use Isapp\SeoMcp\Html\Data\RenderedHtml;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Page\Data\PageRef;

/**
 * Renders a page with a callback. A test uses the callback to give a broken render.
 */
class CallbackHtmlRenderer implements HtmlRenderer
{
    /**
     * @param  Closure(PageRef): ?RenderedHtml  $render
     */
    public function __construct(private Closure $render) {}

    public function renderPage(PageRef $ref): ?RenderedHtml
    {
        return ($this->render)($ref);
    }

    public function renderUrl(string $url): ?RenderedHtml
    {
        return null;
    }
}
