<?php

namespace Isapp\SeoMcp\Tests\Unit;

use Illuminate\Support\Facades\File;
use Isapp\SeoMcp\Tests\TestCase;

class ConfigTest extends TestCase
{
    public function test_config_is_merged_with_package_defaults(): void
    {
        $this->assertSame(['en'], config('seo-mcp.locales'));
        $this->assertNull(config('seo-mcp.token'));
        $this->assertSame(resource_path('seo-mcp/prompts'), config('seo-mcp.prompts.path'));
        $this->assertSame([], config('seo-mcp.roles'));
        $this->assertSame([], config('seo-mcp.markets'));
        $this->assertSame(['brand' => ['names' => [], 'domains' => [], 'profiles' => [], 'description' => null], 'competitors' => [], 'prompts' => []], config('seo-mcp.ai_visibility'));
    }

    public function test_config_is_publishable(): void
    {
        // Remove the published file after the test, so that it does not stay in the Testbench skeleton.
        $this->beforeApplicationDestroyed(fn () => File::delete(config_path('seo-mcp.php')));

        $this->artisan('vendor:publish', ['--tag' => 'seo-mcp-config'])->assertSuccessful();
        $this->assertFileExists(config_path('seo-mcp.php'));
    }
}
