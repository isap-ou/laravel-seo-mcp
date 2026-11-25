<?php

namespace Isapp\SeoMcp\Tests\Feature\Http;

use Carbon\CarbonImmutable;
use Illuminate\Testing\TestResponse;
use Isapp\SeoMcp\Html\Data\RenderedHtml;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Isapp\SeoMcp\Tests\Fixtures\Html\CallbackHtmlRenderer;
use Isapp\SeoMcp\Tests\Fixtures\Html\FakeHtmlRenderer;
use Isapp\SeoMcp\Tests\TestCase;

class ContractApiTest extends TestCase
{
    private const TOKEN = 'test-token-1234567890';

    protected function defineEnvironment($app): void
    {
        $app['config']->set('seo-mcp.token', self::TOKEN);
        $app['config']->set('seo-mcp.locales', ['en', 'nl']);
        $app['config']->set('seo-mcp.prompts.path', __DIR__.'/../../Fixtures/Prompt/prompts');
        $app['config']->set('app.url', 'https://example.test');
    }

    public function test_a_request_without_a_token_gets_401_with_the_protocol_header_but_no_version(): void
    {
        $response = $this->getJson('/seo-mcp/locales');

        $response->assertStatus(401)->assertJson(['message' => 'The SEO MCP token is missing or wrong.']);
        $response->assertHeader('X-SeoMcp-Protocol', '1.2');
        $response->assertHeaderMissing('X-SeoMcp-Client-Version');
    }

    public function test_a_wrong_token_gets_401(): void
    {
        $this->getJson('/seo-mcp/locales', ['X-SeoMcp-Token' => 'wrong'])->assertStatus(401);
        $this->postJson('/seo-mcp/render', ['url' => 'https://example.test/en/page'], ['X-SeoMcp-Token' => 'wrong'])->assertStatus(401);
    }

    public function test_the_rate_limit_also_counts_wrong_tokens(): void
    {
        // The routes read the limit when the app boots (defineEnvironment: 300). The test sends one request more.
        for ($request = 1; $request <= 300; $request++) {
            $this->getJson('/seo-mcp/locales', ['X-SeoMcp-Token' => 'guess-'.$request])->assertStatus(401);
        }

        $this->getJson('/seo-mcp/locales', ['X-SeoMcp-Token' => self::TOKEN])
            ->assertStatus(429)
            ->assertHeader('X-SeoMcp-Protocol', '1.2');
    }

    public function test_html_with_invalid_utf8_is_still_json(): void
    {
        $this->app->instance(HtmlRenderer::class, new CallbackHtmlRenderer(fn (PageRef $ref): RenderedHtml => new RenderedHtml(
            ref: $ref,
            url: 'https://example.test/en/page',
            status: PageStatus::Published,
            statusCode: 200,
            renderedAt: CarbonImmutable::parse('2026-11-05T10:00:00Z'),
            html: "<html><body>Caf\xE9</body></html>",
        )));

        $response = $this->hub('POST', '/seo-mcp/render', ['ref' => ['type' => 'page', 'id' => '1', 'locale' => 'en']]);

        $response->assertOk();
        $this->assertSame("<html><body>Caf\u{FFFD}</body></html>", $response->json('html'));
    }

    public function test_locales(): void
    {
        $response = $this->hub('GET', '/seo-mcp/locales');

        $response->assertOk()->assertExactJson(['locales' => ['en', 'nl']]);
        $this->assertProtocolHeaders($response);
    }

    public function test_render_a_page_by_ref(): void
    {
        $this->app->instance(HtmlRenderer::class, new FakeHtmlRenderer);

        $response = $this->hub('POST', '/seo-mcp/render', ['ref' => ['type' => 'page', 'id' => '1', 'locale' => 'en']]);

        $response->assertOk()->assertJson([
            'ref' => ['type' => 'page', 'id' => '1', 'locale' => 'en'],
            'url' => 'https://example.test/en/page',
            'status' => 'published',
            'status_code' => 200,
            'rendered_at' => '2026-11-05T10:00:00Z',
        ]);
        $this->assertStringContainsString('<html', (string) $response->json('html'));
        $this->assertProtocolHeaders($response);
    }

    public function test_render_a_url_of_this_site(): void
    {
        $this->app->instance(HtmlRenderer::class, new FakeHtmlRenderer);

        $this->hub('POST', '/seo-mcp/render', ['url' => 'HTTPS://EXAMPLE.TEST/en/page#top'])
            ->assertOk()
            ->assertJson(['ref' => null, 'url' => 'https://example.test/en/page']);
    }

    public function test_render_a_url_of_another_host_gets_422(): void
    {
        $this->app->instance(HtmlRenderer::class, new FakeHtmlRenderer);

        $this->hub('POST', '/seo-mcp/render', ['url' => 'https://evil.test/en/page'])
            ->assertStatus(422)
            ->assertJson(['message' => 'URL is not on this site: https://evil.test/en/page']);
    }

    public function test_render_an_unknown_page_gets_404(): void
    {
        $this->app->instance(HtmlRenderer::class, new FakeHtmlRenderer);

        $this->hub('POST', '/seo-mcp/render', ['ref' => ['type' => 'page', 'id' => '404', 'locale' => 'en']])
            ->assertNotFound()
            ->assertJson(['message' => 'HTML is not available for page/404/en']);
    }

    public function test_render_checks_the_input(): void
    {
        $this->app->instance(HtmlRenderer::class, new FakeHtmlRenderer);

        $this->hub('POST', '/seo-mcp/render', ['ref' => ['type' => 'page', 'id' => '1', 'locale' => 'de']])
            ->assertStatus(422)->assertJsonValidationErrors(['ref.locale']);
        $this->hub('POST', '/seo-mcp/render', [])
            ->assertStatus(422)->assertJsonValidationErrors(['ref', 'url']);
        $this->hub('POST', '/seo-mcp/render', ['ref' => ['type' => 'page', 'id' => '1', 'locale' => 'en'], 'url' => 'https://example.test/'])
            ->assertStatus(422)->assertJsonValidationErrors(['ref']);
    }

    public function test_render_without_a_renderer_gets_501(): void
    {
        $this->hub('POST', '/seo-mcp/render', ['ref' => ['type' => 'page', 'id' => '1', 'locale' => 'en']])
            ->assertStatus(501)
            ->assertJson(['message' => 'HtmlRenderer is not bound. Bind an implementation in your service provider.']);
    }

    public function test_an_invalid_render_gets_500(): void
    {
        $this->app->instance(HtmlRenderer::class, new CallbackHtmlRenderer(fn (PageRef $ref): RenderedHtml => new RenderedHtml(
            ref: new PageRef('page', '1', 'de'),
            url: 'https://example.test/en/page',
            status: PageStatus::Published,
            statusCode: 200,
            renderedAt: CarbonImmutable::parse('2026-11-05T10:00:00Z'),
            html: '<html></html>',
        )));

        $this->hub('POST', '/seo-mcp/render', ['ref' => ['type' => 'page', 'id' => '1', 'locale' => 'en']])
            ->assertStatus(500)
            ->assertJson(['message' => 'HtmlRenderer returned an invalid result: The selected ref.locale is invalid.']);
    }

    public function test_render_batch_gives_one_result_for_each_item_in_order(): void
    {
        $this->app->instance(HtmlRenderer::class, new FakeHtmlRenderer);

        $response = $this->hub('POST', '/seo-mcp/render-batch', ['items' => [
            ['ref' => ['type' => 'page', 'id' => '1', 'locale' => 'en']],
            ['ref' => ['type' => 'page', 'id' => '404', 'locale' => 'en']],
            ['url' => 'https://evil.test/en/page'],
            ['ref' => ['type' => 'page', 'id' => '1', 'locale' => 'de']],
            ['ref' => ['type' => 'page', 'id' => '1', 'locale' => 'en'], 'url' => 'https://example.test/'],
            ['url' => 'https://example.test/en/page'],
        ]]);

        $response->assertOk();
        $this->assertSame([200, 404, 422, 422, 422, 200], array_column($response->json('results'), 'status'));
        $this->assertStringContainsString('<html', (string) $response->json('results.0.page.html'));
        $this->assertSame('HTML is not available for page/404/en', $response->json('results.1.message'));
        $this->assertSame('URL is not on this site: https://evil.test/en/page', $response->json('results.2.message'));
        $this->assertSame('The locale must be one of the site locales: en, nl.', $response->json('results.3.message'));
        $this->assertSame('https://example.test/en/page', $response->json('results.5.page.url'));
        $this->assertProtocolHeaders($response);
    }

    public function test_render_batch_keeps_the_other_items_when_one_render_throws(): void
    {
        $this->app->instance(HtmlRenderer::class, new CallbackHtmlRenderer(function (PageRef $ref): RenderedHtml {
            if ($ref->id === 'boom') {
                throw new \RuntimeException('Template error');
            }

            return new RenderedHtml($ref, 'https://example.test/en/old', PageStatus::Published, 301, CarbonImmutable::parse('2026-11-05T10:00:00Z'), '');
        }));

        $response = $this->hub('POST', '/seo-mcp/render-batch', ['items' => [
            ['ref' => ['type' => 'page', 'id' => 'boom', 'locale' => 'en']],
            ['ref' => ['type' => 'page', 'id' => 'old', 'locale' => 'en']],
        ]]);

        $response->assertOk();
        $this->assertSame(['status' => 500, 'message' => 'HtmlRenderer failed (RuntimeException). See the log of the site.'], $response->json('results.0'));
        $this->assertSame(301, $response->json('results.1.page.status_code'));
    }

    public function test_render_batch_takes_1_to_20_items(): void
    {
        $this->app->instance(HtmlRenderer::class, new FakeHtmlRenderer);

        $this->hub('POST', '/seo-mcp/render-batch', ['items' => []])->assertStatus(422)->assertJsonValidationErrors(['items']);
        $this->hub('POST', '/seo-mcp/render-batch', ['items' => array_fill(0, 21, ['url' => 'https://example.test/'])])
            ->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_render_batch_without_a_renderer_gets_501(): void
    {
        $this->hub('POST', '/seo-mcp/render-batch', ['items' => [['url' => 'https://example.test/']]])->assertStatus(501);
    }

    public function test_prompts(): void
    {
        $response = $this->hub('GET', '/seo-mcp/prompts');

        $response->assertOk()->assertExactJson(['prompts' => [
            ['name' => 'article', 'description' => 'Article prompt'],
            ['name' => 'seo-review', 'description' => null],
        ]]);
        $this->assertProtocolHeaders($response);
    }

    public function test_one_prompt(): void
    {
        $this->hub('GET', '/seo-mcp/prompts/article')
            ->assertOk()
            ->assertExactJson(['name' => 'article', 'text' => "# Article prompt\n\nWrite an article for the page. Use the content profile of the site."]);
    }

    public function test_an_unknown_prompt_gets_404(): void
    {
        $this->hub('GET', '/seo-mcp/prompts/missing')->assertNotFound()->assertJson(['message' => 'Prompt not found: missing']);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function hub(string $method, string $uri, array $body = []): TestResponse
    {
        return $this->json($method, $uri, $body, ['X-SeoMcp-Token' => self::TOKEN]);
    }

    private function assertProtocolHeaders(TestResponse $response): void
    {
        $response->assertHeader('X-SeoMcp-Protocol', '1.2');
        $this->assertNotEmpty($response->headers->get('X-SeoMcp-Client-Version'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }
}
