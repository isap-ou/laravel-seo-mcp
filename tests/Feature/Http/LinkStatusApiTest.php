<?php

namespace Isapp\SeoMcp\Tests\Feature\Http;

use Illuminate\Testing\TestResponse;
use Isapp\SeoMcp\Tests\TestCase;
use RuntimeException;

/**
 * POST /seo-mcp/link-status: the HTTP kernel of the app handles a GET request of each URL. No network request.
 */
class LinkStatusApiTest extends TestCase
{
    private const TOKEN = 'test-token-1234567890';

    protected function defineEnvironment($app): void
    {
        $app['config']->set('seo-mcp.token', self::TOKEN);
        $app['config']->set('app.url', 'https://example.test');
        $app['config']->set('session.driver', 'file');
        // The "web" middleware group encrypts the cookies.
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }

    protected function defineRoutes($router): void
    {
        $router->get('/ok', fn () => 'ok')->middleware('web');
        $router->get('/old', fn () => redirect('/new', 301));
        $router->get('/private', fn () => abort(403));
        $router->get('/boom', fn () => throw new RuntimeException('secret SQL'));
        $router->get('/local-only', fn () => request()->ip() === '127.0.0.1' ? 'admin' : abort(403));
    }

    public function test_it_gives_the_status_of_each_url_in_order(): void
    {
        $response = $this->linkStatus([
            'https://example.test/ok',
            'https://example.test/old',
            'https://example.test/missing',
            'https://example.test/private',
            'https://example.test/boom',
            'https://evil.test/ok',
        ]);

        $response->assertOk();
        $this->assertSame([200, 301, 404, 403, 500, null], array_column($response->json('results'), 'status_code'));
        $this->assertSame('https://example.test/new', $response->json('results.1.location'));
        $this->assertSame('URL is not on this site: https://evil.test/ok', $response->json('results.5.message'));
        $this->assertStringNotContainsString('secret SQL', (string) $response->getContent());
        $response->assertHeader('X-SeoMcp-Protocol', '1.2');
    }

    public function test_the_internal_request_does_not_come_from_the_loopback_address(): void
    {
        $this->linkStatus(['https://example.test/local-only'])->assertOk()->assertJsonPath('results.0.status_code', 403);
    }

    public function test_the_check_writes_no_session_and_keeps_the_request(): void
    {
        $this->linkStatus(['https://example.test/ok'])->assertOk();

        $this->assertSame('file', config('session.driver'));
        $this->assertSame('/seo-mcp/link-status', '/'.request()->path());
    }

    public function test_it_takes_1_to_100_urls(): void
    {
        $this->linkStatus([])->assertStatus(422)->assertJsonValidationErrors(['urls']);
        $this->linkStatus(array_fill(0, 101, 'https://example.test/ok'))->assertStatus(422)->assertJsonValidationErrors(['urls']);
    }

    public function test_it_needs_the_token(): void
    {
        $this->postJson('/seo-mcp/link-status', ['urls' => ['https://example.test/ok']])->assertStatus(401);
    }

    /**
     * @param  list<string>  $urls
     */
    private function linkStatus(array $urls): TestResponse
    {
        return $this->postJson('/seo-mcp/link-status', ['urls' => $urls], ['X-SeoMcp-Token' => self::TOKEN]);
    }
}
