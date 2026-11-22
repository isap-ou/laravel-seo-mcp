<?php

namespace Isapp\SeoMcp\Tests\Feature\Testing;

use Isapp\SeoMcp\Prompt\Data\Prompt;
use Isapp\SeoMcp\Prompt\Data\PromptSummary;
use Isapp\SeoMcp\Prompt\PromptProvider;
use Isapp\SeoMcp\Testing\AssertsSeoMcpContracts;
use Isapp\SeoMcp\Tests\Fixtures\Prompt\FakePromptProvider;
use Isapp\SeoMcp\Tests\TestCase;
use PHPUnit\Framework\AssertionFailedError;

class AssertsPromptContractTest extends TestCase
{
    use AssertsSeoMcpContracts;

    public function test_the_default_provider_passes(): void
    {
        config()->set('seo-mcp.prompts.path', __DIR__.'/../../Fixtures/Prompt/prompts');

        $this->assertPromptContract();
    }

    public function test_a_good_fake_passes(): void
    {
        $this->bindPrompts([new PromptSummary('a', 'A')], ['a' => new Prompt('a', 'Text A')]);

        $this->assertPromptContract();
    }

    public function test_a_listed_name_without_a_prompt_fails(): void
    {
        $this->bindPrompts([new PromptSummary('a')], []);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('returned no prompt for the listed name "a"');
        $this->assertPromptContract();
    }

    public function test_a_repeated_name_fails(): void
    {
        $this->bindPrompts([new PromptSummary('a'), new PromptSummary('a')], ['a' => new Prompt('a', 'Text A')]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('more than one time');
        $this->assertPromptContract();
    }

    public function test_a_prompt_with_another_name_fails(): void
    {
        $this->bindPrompts([new PromptSummary('a')], ['a' => new Prompt('b', 'Text B')]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('returned the prompt "b"');
        $this->assertPromptContract();
    }

    public function test_an_empty_text_fails(): void
    {
        $this->bindPrompts([new PromptSummary('a')], ['a' => new Prompt('a', "  \n")]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('has no text');
        $this->assertPromptContract();
    }

    public function test_a_prompt_for_an_unknown_name_fails(): void
    {
        $this->bindPrompts([], [], new Prompt('any', 'Any text'));

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('must return null for an unknown name');
        $this->assertPromptContract();
    }

    /**
     * @param  list<PromptSummary>  $summaries
     * @param  array<string, Prompt>  $prompts
     */
    private function bindPrompts(array $summaries, array $prompts, ?Prompt $unknown = null): void
    {
        $this->app->instance(PromptProvider::class, new FakePromptProvider($summaries, $prompts, $unknown));
    }
}
