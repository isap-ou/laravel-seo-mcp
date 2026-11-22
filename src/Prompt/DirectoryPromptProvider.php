<?php

namespace Isapp\SeoMcp\Prompt;

use Illuminate\Filesystem\Filesystem;
use Isapp\SeoMcp\Prompt\Data\Prompt;
use Isapp\SeoMcp\Prompt\Data\PromptSummary;
use SplFileInfo;

/**
 * The default PromptProvider. Each "*.md" file in "seo-mcp.prompts.path" is one prompt.
 *
 * The file name without ".md" is the prompt name. The first "# " heading line is the description.
 * The prompt text is the full file content. A missing directory gives no prompts.
 */
class DirectoryPromptProvider implements PromptProvider
{
    public function __construct(private Filesystem $files) {}

    public function list(): iterable
    {
        foreach ($this->promptFiles() as $name => $file) {
            yield new PromptSummary($name, $this->description($file));
        }
    }

    public function find(string $name): ?Prompt
    {
        // The name selects one of the listed files. It is never part of a path, so it cannot leave the directory.
        $file = $this->promptFiles()[$name] ?? null;

        if ($file === null) {
            return null;
        }

        return new Prompt($name, trim($this->files->get($file->getPathname())));
    }

    /**
     * @return array<string, SplFileInfo> prompt name => file, sorted by name
     */
    private function promptFiles(): array
    {
        $directory = (string) config('seo-mcp.prompts.path');

        if ($directory === '' || ! $this->files->isDirectory($directory)) {
            return [];
        }

        $prompts = [];

        foreach ($this->files->files($directory) as $file) {
            if (strtolower($file->getExtension()) === 'md') {
                $prompts[$file->getBasename('.'.$file->getExtension())] = $file;
            }
        }

        ksort($prompts);

        return $prompts;
    }

    private function description(SplFileInfo $file): ?string
    {
        if (preg_match('/^#[ \t]+(.+)$/m', $this->files->get($file->getPathname()), $matches) !== 1) {
            return null;
        }

        return trim($matches[1]);
    }
}
