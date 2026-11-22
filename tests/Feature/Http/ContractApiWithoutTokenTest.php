<?php

namespace Isapp\SeoMcp\Tests\Feature\Http;

use Illuminate\Support\Facades\Route;
use Isapp\SeoMcp\Tests\TestCase;

class ContractApiWithoutTokenTest extends TestCase
{
    public function test_without_a_token_the_package_registers_no_routes(): void
    {
        $this->assertNull(config('seo-mcp.token'));
        $this->assertFalse(Route::has('seo-mcp.locales'));

        $this->getJson('/seo-mcp/locales', ['X-SeoMcp-Token' => ''])->assertNotFound();
    }
}
