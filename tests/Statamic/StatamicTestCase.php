<?php

namespace Isapp\SeoMcp\Tests\Statamic;

use Inertia\ServiceProvider as InertiaServiceProvider;
use Isapp\SeoMcp\Tests\TestCase;
use Statamic\Facades\Site;
use Statamic\Providers\StatamicServiceProvider;

/**
 * Boots Statamic 6 on the flat-file fixture app in tests/Fixtures/Statamic.
 *
 * The setup follows Statamic\Testing\AddonTestCase::getEnvironmentSetUp().
 */
abstract class StatamicTestCase extends TestCase
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            StatamicServiceProvider::class,
            InertiaServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $fixtures = dirname(__DIR__).'/Fixtures/Statamic';
        $content = $fixtures.'/content';

        $config = $app['config'];

        $config->set('statamic.editions.pro', true);
        $config->set('statamic.system.multisite', true);
        $config->set('statamic.system.blueprints_path', $fixtures.'/blueprints');
        $config->set('statamic.users.repository', 'file');
        $config->set('statamic.stache.watcher', false);

        $config->set('statamic.stache.stores.taxonomies.directory', $content.'/taxonomies');
        $config->set('statamic.stache.stores.terms.directory', $content.'/taxonomies');
        $config->set('statamic.stache.stores.collections.directory', $content.'/collections');
        $config->set('statamic.stache.stores.entries.directory', $content.'/collections');
        $config->set('statamic.stache.stores.navigation.directory', $content.'/navigation');
        $config->set('statamic.stache.stores.globals.directory', $content.'/globals');
        $config->set('statamic.stache.stores.global-variables.directory', $content.'/globals');
        $config->set('statamic.stache.stores.asset-containers.directory', $content.'/assets');
        $config->set('statamic.stache.stores.nav-trees.directory', $content.'/structures/navigation');
        $config->set('statamic.stache.stores.collection-trees.directory', $content.'/structures/collections');
        $config->set('statamic.stache.stores.form-submissions.directory', $content.'/submissions');
        $config->set('statamic.stache.stores.users.directory', $fixtures.'/users');

        $config->set('filesystems.disks.assets', [
            'driver' => 'local',
            'root' => $fixtures.'/files/assets',
            'url' => '/assets',
            'visibility' => 'public',
        ]);

        $config->set('view.paths', [$fixtures.'/views', ...$config->get('view.paths', [])]);

        Site::setSites([
            'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => 'http://localhost/'],
            'nl' => ['name' => 'Dutch', 'locale' => 'nl_NL', 'url' => 'http://localhost/nl/'],
        ]);
    }
}
