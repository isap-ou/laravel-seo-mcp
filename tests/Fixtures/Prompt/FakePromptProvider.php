<?php

namespace Isapp\SeoMcp\Tests\Fixtures\Prompt;

use Isapp\SeoMcp\Prompt\Data\Prompt;
use Isapp\SeoMcp\Prompt\Data\PromptSummary;
use Isapp\SeoMcp\Prompt\PromptProvider;

/**
 * A PromptProvider with fixed results. A test can make list() and find() disagree.
 */
class FakePromptProvider implements PromptProvider
{
    /**
     * @param  list<PromptSummary>  $summaries
     * @param  array<string, Prompt>  $prompts  name => the prompt that find() returns
     */
    public function __construct(
        private array $summaries,
        private array $prompts,
        private ?Prompt $unknown = null,
    ) {}

    public function list(): iterable
    {
        return $this->summaries;
    }

    public function find(string $name): ?Prompt
    {
        return $this->prompts[$name] ?? $this->unknown;
    }
}
