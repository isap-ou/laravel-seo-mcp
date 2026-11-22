<?php

namespace Isapp\SeoMcp\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Isapp\SeoMcp\Prompt\Data\PromptSummary;
use Isapp\SeoMcp\Prompt\PromptProvider;

/**
 * GET /seo-mcp/prompts and GET /seo-mcp/prompts/{name}: the prompts of the project.
 */
class PromptController
{
    public function __construct(private PromptProvider $prompts) {}

    public function index(): JsonResponse
    {
        $summaries = [];

        foreach ($this->prompts->list() as $summary) {
            /** @var PromptSummary $summary */
            $summaries[] = $summary->toArray();
        }

        return new JsonResponse(['prompts' => $summaries]);
    }

    public function show(string $name): JsonResponse
    {
        $prompt = $this->prompts->find($name);

        if ($prompt === null) {
            return new JsonResponse(['message' => "Prompt not found: {$name}"], 404);
        }

        return new JsonResponse($prompt->toArray());
    }
}
