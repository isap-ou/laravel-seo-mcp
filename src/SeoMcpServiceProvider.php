<?php

namespace Isapp\SeoMcp;

use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Isapp\SeoMcp\Locale\ConfigLocaleProvider;
use Isapp\SeoMcp\Locale\LocaleProvider;
use Isapp\SeoMcp\Prompt\DirectoryPromptProvider;
use Isapp\SeoMcp\Prompt\PromptProvider;
use Isapp\SeoMcp\Statamic\StatamicDriver;

class SeoMcpServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/seo-mcp.php', 'seo-mcp');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/seo-mcp.php' => config_path('seo-mcp.php'),
        ], 'seo-mcp-config');

        // Without a token, the hub cannot call the project. Then the package registers no contract routes.
        if ((string) config('seo-mcp.token') !== '') {
            $this->loadRoutesFrom(__DIR__.'/../routes/contract.php');
            // The IndexNow key file of the hub submissions (protocol 1.2).
            $this->loadRoutesFrom(__DIR__.'/../routes/indexnow.php');
        }

        // This callback runs after all providers boot. Each binding in it uses bindIf.
        // Then a project binding from the register() method of a project provider wins.
        $this->app->booted(function (Application $app): void {
            if (StatamicDriver::shouldActivate($app)) {
                StatamicDriver::register($app);
            }

            // The package always binds a LocaleProvider. This default comes after the driver.
            // Then the LocaleProvider of the driver wins over the default.
            $app->bindIf(LocaleProvider::class, ConfigLocaleProvider::class);

            // The default prompts come from a directory. A project binding wins.
            $app->bindIf(PromptProvider::class, DirectoryPromptProvider::class);
        });
    }
}
