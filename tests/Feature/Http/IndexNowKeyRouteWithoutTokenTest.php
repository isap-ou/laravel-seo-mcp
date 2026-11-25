<?php

namespace Isapp\SeoMcp\Tests\Feature\Http;

use Isapp\SeoMcp\IndexNow\IndexNowKey;
use Isapp\SeoMcp\Tests\TestCase;

/**
 * Without SEO_MCP_TOKEN the package registers no key file route.
 */
class IndexNowKeyRouteWithoutTokenTest extends TestCase
{
    public function test_no_token_gives_no_key_file(): void
    {
        $this->get('/'.(new IndexNowKey)->for('').'.txt')->assertNotFound();
    }
}
