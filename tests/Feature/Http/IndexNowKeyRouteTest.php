<?php

namespace Isapp\SeoMcp\Tests\Feature\Http;

use Isapp\SeoMcp\IndexNow\IndexNowKey;
use Isapp\SeoMcp\Tests\TestCase;

/**
 * The IndexNow key file at the site root (protocol 1.2). The hub derives the same key from the same token.
 */
class IndexNowKeyRouteTest extends TestCase
{
    private const TOKEN = 'test-token-1234567890';

    protected function defineEnvironment($app): void
    {
        $app['config']->set('seo-mcp.token', self::TOKEN);
    }

    public function test_the_key_is_the_hmac_of_the_token(): void
    {
        // The shared test vector of the package and the hub (the hub test IndexNowKeyTest has the same values).
        $this->assertSame(
            '52d7023448f15b2da47fe834b131b89bdb830b5b3fac6c37ff4854275c6b781b',
            (new IndexNowKey)->for('shared-test-token'),
        );
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (new IndexNowKey)->for(self::TOKEN));
    }

    public function test_the_key_file_answers_the_key_without_the_token_header(): void
    {
        $key = (new IndexNowKey)->for(self::TOKEN);

        $response = $this->get("/{$key}.txt");

        $response->assertOk();
        $this->assertSame($key, $response->getContent());
        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_another_key_is_not_found(): void
    {
        $this->get('/'.(new IndexNowKey)->for('another-token').'.txt')->assertNotFound();
        $this->get('/robots.txt')->assertNotFound();
    }

    /**
     * The route takes any key of 64 hex characters, and the controller compares it with the key of the token at the
     * request. So a token change works also when the project caches the routes.
     */
    public function test_a_new_token_gives_the_new_key_without_a_new_route(): void
    {
        config(['seo-mcp.token' => 'a-newer-token-0987654321']);
        $newKey = (new IndexNowKey)->for('a-newer-token-0987654321');

        $this->get("/{$newKey}.txt")->assertOk()->assertContent($newKey);
        $this->get('/'.(new IndexNowKey)->for(self::TOKEN).'.txt')->assertNotFound();
    }
}
