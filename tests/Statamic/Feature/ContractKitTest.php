<?php

namespace Isapp\SeoMcp\Tests\Statamic\Feature;

use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Statamic\Sitemap\PecotamicSitemapProvider;
use Isapp\SeoMcp\Testing\AssertsSeoMcpContracts;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;

/**
 * Runs the public contract test kit against the Statamic driver and the fixture app.
 */
class ContractKitTest extends StatamicTestCase
{
    use AssertsSeoMcpContracts;

    public function test_content_contract_and_no_fallback(): void
    {
        $this->assertContentContract(new PageRef('pages', 'home', 'en'));
        $this->assertNoLocaleFallback(new PageRef('pages', 'about-nl', 'nl'), 'title');
        $this->assertNoLocaleFallback(new PageRef('pages', 'about-nl', 'nl'), 'blocks.0.text');
    }

    public function test_sitemap_contract(): void
    {
        $this->app->instance(SitemapProvider::class, app(PecotamicSitemapProvider::class));

        $this->assertSitemapContract();
    }

    public function test_render_leaves_no_trace(): void
    {
        $this->assertHtmlRenderLeavesNoTrace(new PageRef('pages', 'home-nl', 'nl'));
    }
}
