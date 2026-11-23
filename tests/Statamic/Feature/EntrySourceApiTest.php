<?php

namespace Isapp\SeoMcp\Tests\Statamic\Feature;

use Illuminate\Testing\TestResponse;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;

/**
 * GET /seo-mcp/entry-source with the Statamic driver. The tests come from the tool get-entry-source of the package 0.x
 * (commit 05b77ee): the hub now calls this route.
 */
class EntrySourceApiTest extends StatamicTestCase
{
    private const TOKEN = 'test-token-1234567890';

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('seo-mcp.token', self::TOKEN);
    }

    public function test_it_gives_the_source_of_one_localization(): void
    {
        $response = $this->source('pages', 'about-nl', 'nl');

        $response->assertOk()->assertJson(['ref' => ['type' => 'pages', 'id' => 'about-nl', 'locale' => 'nl']]);
        $this->assertStringContainsString('origin: about', (string) $response->json('source'));
        $this->assertStringEndsWith('tests/Fixtures/Statamic/content/collections/pages/nl/about.md', (string) $response->json('path'));
    }

    public function test_the_path_is_relative_to_the_base_path(): void
    {
        // In testbench the base path is the testbench skeleton app. The fixture content is not in it.
        // The test moves the base path to the package root, so that the fixture is in the base path.
        // Statamic reads the app namespace from composer.json in the base path. The package root has no "App\" namespace.
        // The test reads the namespace first. The application keeps it after the base path changes.
        $this->app->getNamespace();
        $this->app->setBasePath(dirname(__DIR__, 3));

        $this->source('pages', 'about-nl', 'nl')->assertOk()->assertExactJson([
            'ref' => ['type' => 'pages', 'id' => 'about-nl', 'locale' => 'nl'],
            'path' => 'tests/Fixtures/Statamic/content/collections/pages/nl/about.md',
            'source' => "---\nid: about-nl\norigin: about\n---\n",
        ]);
    }

    public function test_an_unknown_entry_gets_404(): void
    {
        $this->source('pages', 'nope', 'en')->assertNotFound()->assertJson(['message' => 'Page not found: pages/nope/en']);
    }

    public function test_an_entry_in_another_locale_gets_404(): void
    {
        $this->source('pages', 'about-nl', 'en')->assertNotFound()->assertJson(['message' => 'Page not found: pages/about-nl/en']);
    }

    public function test_it_checks_the_locale(): void
    {
        $this->source('pages', 'about-nl', 'de')->assertStatus(422)->assertJsonValidationErrors(['locale']);
    }

    private function source(string $type, string $id, string $locale): TestResponse
    {
        return $this->getJson('/seo-mcp/entry-source?'.http_build_query(['type' => $type, 'id' => $id, 'locale' => $locale]), ['X-SeoMcp-Token' => self::TOKEN]);
    }
}
