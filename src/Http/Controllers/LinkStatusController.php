<?php

namespace Isapp\SeoMcp\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Isapp\SeoMcp\Links\Data\LinkStatus;
use Isapp\SeoMcp\Links\LinkStatusChecker;

/**
 * POST /seo-mcp/link-status: the HTTP status of 1 to 100 URLs of this site (body {"urls": [...]}), without a network
 * request. The answer is {"results": [LinkStatus, ...]} in the order of the URLs.
 */
class LinkStatusController
{
    public function __invoke(Request $request, LinkStatusChecker $checker): JsonResponse
    {
        $validated = $request->validate([
            'urls' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'urls.*' => ['string'],
        ]);

        return new JsonResponse(
            ['results' => array_map(fn (LinkStatus $status): array => $status->toArray(), $checker->check($validated['urls']))],
            options: JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }
}
