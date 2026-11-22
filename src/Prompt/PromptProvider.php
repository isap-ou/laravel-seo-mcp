<?php

namespace Isapp\SeoMcp\Prompt;

use Isapp\SeoMcp\Prompt\Data\Prompt;
use Isapp\SeoMcp\Prompt\Data\PromptSummary;

/**
 * The prompts of the project, for example the copywriting and analysis prompts of the content team.
 * The package always binds a default. A project can bind its own implementation.
 */
interface PromptProvider
{
    /**
     * Get the name and the description of each prompt.
     *
     * @return iterable<PromptSummary>
     */
    public function list(): iterable;

    /**
     * Get one prompt by its name. Return null when the project has no prompt with this name.
     */
    public function find(string $name): ?Prompt;
}
