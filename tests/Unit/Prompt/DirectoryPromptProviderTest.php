<?php

namespace Isapp\SeoMcp\Tests\Unit\Prompt;

use Isapp\SeoMcp\Prompt\Data\PromptSummary;
use Isapp\SeoMcp\Prompt\DirectoryPromptProvider;
use Isapp\SeoMcp\Prompt\PromptProvider;
use Isapp\SeoMcp\Tests\TestCase;

class DirectoryPromptProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('seo-mcp.prompts.path', __DIR__.'/../../Fixtures/Prompt/prompts');
    }

    public function test_the_package_binds_the_directory_provider(): void
    {
        $this->assertInstanceOf(DirectoryPromptProvider::class, app(PromptProvider::class));
    }

    public function test_list_gives_each_markdown_file_sorted_by_name(): void
    {
        $summaries = iterator_to_array(app(PromptProvider::class)->list(), false);

        $this->assertEquals([
            new PromptSummary('article', 'Article prompt'),
            new PromptSummary('seo-review', null),
        ], $summaries);
    }

    public function test_find_gives_the_full_file_text(): void
    {
        $prompt = app(PromptProvider::class)->find('seo-review');

        $this->assertNotNull($prompt);
        $this->assertSame('seo-review', $prompt->name);
        $this->assertSame("Review the SEO of the page. List the problems first.\n\n## Output\n\nA Markdown list.", $prompt->text);
    }

    public function test_find_gives_null_for_an_unknown_name_or_a_path(): void
    {
        $provider = app(PromptProvider::class);

        $this->assertNull($provider->find('missing'));
        $this->assertNull($provider->find('notes'));
        $this->assertNull($provider->find('../prompts/article'));
    }

    public function test_a_missing_directory_gives_no_prompts(): void
    {
        config()->set('seo-mcp.prompts.path', __DIR__.'/no-such-directory');

        $this->assertSame([], iterator_to_array(app(PromptProvider::class)->list(), false));
        $this->assertNull(app(PromptProvider::class)->find('article'));
    }
}
