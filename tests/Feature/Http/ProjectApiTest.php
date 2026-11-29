<?php

namespace Isapp\SeoMcp\Tests\Feature\Http;

use Illuminate\Testing\TestResponse;
use Isapp\SeoMcp\Sitemap\SitemapProvider;
use Isapp\SeoMcp\Tests\Fixtures\Sitemap\FakeSitemapProvider;
use Isapp\SeoMcp\Tests\TestCase;

/**
 * GET /seo-mcp/project: the sitemap URL and the keyword markets of the site.
 */
class ProjectApiTest extends TestCase
{
    private const TOKEN = 'test-token-1234567890';

    protected function defineEnvironment($app): void
    {
        $app['config']->set('seo-mcp.token', self::TOKEN);
    }

    public function test_it_gives_the_sitemap_url_and_the_markets(): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([], 'https://example.test/sitemap.xml'));
        config()->set('seo-mcp.markets', [
            'nl' => ['countries' => ['BE', 'NL'], 'bing_countries' => ['NL']],
            'en' => ['countries' => ['US'], 'google_ads_language' => 'en', 'dataforseo_language_code' => 'en'],
        ]);

        $response = $this->project();

        $response->assertOk()->assertExactJson([
            'sitemap_url' => 'https://example.test/sitemap.xml',
            'markets' => [
                [
                    'language' => 'nl',
                    'countries' => ['BE', 'NL'],
                    'google_ads_language' => null,
                    'bing_countries' => ['NL'],
                    'autocomplete_countries' => null,
                    'dataforseo_countries' => null,
                    'autocomplete_language' => null,
                    'dataforseo_language_code' => null,
                ],
                [
                    'language' => 'en',
                    'countries' => ['US'],
                    'google_ads_language' => 'en',
                    'bing_countries' => null,
                    'autocomplete_countries' => null,
                    'dataforseo_countries' => null,
                    'autocomplete_language' => null,
                    'dataforseo_language_code' => 'en',
                ],
            ],
            'ai_visibility' => ['brand' => ['names' => [], 'domains' => [], 'profiles' => [], 'description' => null], 'competitors' => [], 'prompts' => []],
        ]);
        $response->assertHeader('X-SeoMcp-Protocol', '1.3');
    }

    public function test_without_a_sitemap_provider_and_markets_it_gives_null_and_an_empty_list(): void
    {
        $this->project()->assertOk()->assertExactJson([
            'sitemap_url' => null,
            'markets' => [],
            'ai_visibility' => ['brand' => ['names' => [], 'domains' => [], 'profiles' => [], 'description' => null], 'competitors' => [], 'prompts' => []],
        ]);
    }

    public function test_an_invalid_market_gets_500(): void
    {
        config()->set('seo-mcp.markets', ['nl' => ['countries' => []]]);

        $this->project()
            ->assertStatus(500)
            ->assertJson(['message' => 'seo-mcp.markets is invalid: Market "nl": The countries field is required.']);
    }

    public function test_a_relative_sitemap_url_gets_500(): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([], '/sitemap.xml'));

        $this->project()
            ->assertStatus(500)
            ->assertJson(['message' => 'SitemapProvider::url() returned an invalid URL: /sitemap.xml. Return an absolute http(s) URL or null.']);
    }

    public function test_a_market_with_an_unknown_key_gets_500(): void
    {
        config()->set('seo-mcp.markets', ['nl' => ['countries' => ['BE'], 'bing_country' => ['BE']]]);

        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.markets is invalid: Market "nl": the key "bing_country" is unknown.']);
    }

    public function test_a_market_language_with_a_region_gets_500(): void
    {
        config()->set('seo-mcp.markets', ['nl-BE' => ['countries' => ['BE']]]);

        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.markets is invalid: Market "nl-BE": The language field format is invalid.']);
    }

    public function test_a_sitemap_url_with_a_host_that_is_not_ascii_passes(): void
    {
        $this->app->instance(SitemapProvider::class, new FakeSitemapProvider([], 'https://bücher.example/sitemap.xml'));

        $this->project()->assertOk()->assertJson(['sitemap_url' => 'https://bücher.example/sitemap.xml']);
    }

    public function test_it_gives_the_ai_visibility_data(): void
    {
        config()->set('seo-mcp.ai_visibility', [
            'brand' => ['names' => ['ISAPP'], 'domains' => ['isapp.be']],
            'competitors' => [['names' => ['Other'], 'domains' => ['other.be']], ['names' => ['Third']]],
            'prompts' => [
                'agency-nl' => ['prompt' => ' Welk webbureau in Gent? ', 'language' => 'nl', 'country' => 'be'],
                'plain' => ['prompt' => 'Which Laravel agency?'],
            ],
        ]);

        $this->project()->assertOk()->assertJson(['ai_visibility' => [
            'brand' => ['names' => ['ISAPP'], 'domains' => ['isapp.be']],
            'competitors' => [['names' => ['Other'], 'domains' => ['other.be']], ['names' => ['Third'], 'domains' => []]],
            'prompts' => [
                ['key' => 'agency-nl', 'prompt' => 'Welk webbureau in Gent?', 'language' => 'nl', 'country' => 'BE'],
                ['key' => 'plain', 'prompt' => 'Which Laravel agency?', 'language' => null, 'country' => null],
            ],
        ]]);
    }

    public function test_it_gives_the_brand_profiles_and_the_description(): void
    {
        config()->set('seo-mcp.ai_visibility', [
            'brand' => [
                'names' => ['ISAPP'],
                'domains' => ['isapp.be'],
                'profiles' => [' https://www.linkedin.com/company/isapp ', 'https://clutch.co/profile/isapp'],
                'description' => '  Web agency in Ghent that builds Laravel sites.  ',
            ],
            'competitors' => [['names' => ['Other'], 'domains' => ['other.be']]],
        ]);

        $this->project()->assertOk()->assertJson(['ai_visibility' => [
            'brand' => [
                'names' => ['ISAPP'],
                'domains' => ['isapp.be'],
                'profiles' => ['https://www.linkedin.com/company/isapp', 'https://clutch.co/profile/isapp'],
                'description' => 'Web agency in Ghent that builds Laravel sites.',
            ],
            'competitors' => [['names' => ['Other'], 'domains' => ['other.be'], 'profiles' => [], 'description' => null]],
        ]]);
    }

    public function test_an_empty_description_gives_null(): void
    {
        config()->set('seo-mcp.ai_visibility.brand', ['names' => ['ISAPP'], 'domains' => [], 'description' => '  ']);

        $this->project()->assertOk()->assertJson(['ai_visibility' => ['brand' => ['description' => null]]]);
    }

    public function test_invalid_brand_profiles_or_description_get_500(): void
    {
        config()->set('seo-mcp.ai_visibility.brand', ['names' => ['ISAPP'], 'domains' => [], 'profiles' => ['linkedin.com/company/isapp']]);
        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.ai_visibility is invalid: seo-mcp.ai_visibility.brand.profiles.0 must be an absolute http(s) URL.']);

        config()->set('seo-mcp.ai_visibility.brand', ['names' => ['ISAPP'], 'domains' => [], 'profiles' => 'https://www.linkedin.com/company/isapp']);
        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.ai_visibility is invalid: seo-mcp.ai_visibility.brand.profiles must be an array.']);

        config()->set('seo-mcp.ai_visibility.brand', ['names' => ['ISAPP'], 'domains' => [], 'description' => str_repeat('a', 301)]);
        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.ai_visibility is invalid: seo-mcp.ai_visibility: The brand.description field must not be greater than 300 characters.']);

        config()->set('seo-mcp.ai_visibility.brand', ['names' => ['ISAPP'], 'domains' => [], 'description' => ['Web agency']]);
        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.ai_visibility is invalid: seo-mcp.ai_visibility.brand.description must be a string.']);

        config()->set('seo-mcp.ai_visibility.brand', ['names' => ['ISAPP'], 'domains' => []]);
        config()->set('seo-mcp.ai_visibility.competitors', [['names' => ['Other'], 'profiles' => ['https://other.be']]]);
        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.ai_visibility is invalid: seo-mcp.ai_visibility.competitors.0: the key "profiles" is unknown.']);
    }

    public function test_invalid_ai_visibility_data_gets_500(): void
    {
        config()->set('seo-mcp.ai_visibility.prompts', ['x' => ['prompt' => 'Q', 'contry' => 'BE']]);
        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.ai_visibility is invalid: seo-mcp.ai_visibility.prompts.x: the key "contry" is unknown.']);

        config()->set('seo-mcp.ai_visibility.prompts', ['x' => ['prompt' => 'Q', 'country' => 'Belgium']]);
        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.ai_visibility is invalid: seo-mcp.ai_visibility: The prompts.0.country field format is invalid.']);

        config()->set('seo-mcp.ai_visibility.prompts', ['x' => ['prompt' => '']]);
        $this->project()->assertStatus(500);

        config()->set('seo-mcp.ai_visibility.prompts', ['x' => ['prompt' => 'Q', 'language' => str_repeat('n', 36)]]);
        $this->project()->assertStatus(500);

        config()->set('seo-mcp.ai_visibility.prompts', [str_repeat('k', 256) => ['prompt' => 'Q']]);
        $this->project()->assertStatus(500);

        config()->set('seo-mcp.ai_visibility.prompts', 'Which agency?');
        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.ai_visibility is invalid: seo-mcp.ai_visibility.prompts must be an array.']);

        config()->set('seo-mcp.ai_visibility.prompts', []);
        config()->set('seo-mcp.ai_visibility.competitors', ['Other Agency']);
        $this->project()->assertStatus(500)->assertJson(['message' => 'seo-mcp.ai_visibility is invalid: seo-mcp.ai_visibility.competitors.0 must be an array.']);
    }

    public function test_it_needs_the_token(): void
    {
        $this->getJson('/seo-mcp/project')->assertStatus(401);
    }

    private function project(): TestResponse
    {
        return $this->getJson('/seo-mcp/project', ['X-SeoMcp-Token' => self::TOKEN]);
    }
}
