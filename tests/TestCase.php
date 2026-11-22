<?php

namespace Isapp\SeoMcp\Tests;

use Illuminate\Support\Facades\Http;
use Isapp\SeoMcp\SeoMcpServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Spatie\LaravelData\LaravelDataServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A test must fake every HTTP request. A request without a fake fails the test.
        Http::preventStrayRequests();
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            LaravelDataServiceProvider::class,
            SeoMcpServiceProvider::class,
        ];
    }
}
