<?php

namespace Isapp\SeoMcp\Statamic\Support;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;

/**
 * Gives one in-process render its own request-scoped instances.
 *
 * The HTTP kernel forgets the scoped instances of the container between two requests.
 * Many renders in one request do not get this. A scoped accumulator, for example a JSON-LD collector,
 * then keeps the data of page N-1 when page N renders.
 *
 * forget() takes out the scoped instances and the named singletons. The render resolves new ones.
 * restore() takes out the instances of the render and puts back the instances from before.
 * The facades of all these abstracts also forget their cached instance.
 */
final class FreshInstances
{
    /**
     * @param  list<string>  $abstracts  Container abstracts that are singletons with page state.
     */
    public function __construct(
        private Container $app,
        private array $abstracts,
    ) {}

    /**
     * Forget the scoped instances and the named singletons.
     *
     * @return array<string, mixed> The instances that this call took out. Give them to restore().
     */
    public function forget(): array
    {
        $before = $this->instances();
        $this->forgetAll();
        $taken = array_diff_key($before, $this->instances());
        $this->clearFacades(array_keys($taken));

        return $taken;
    }

    /**
     * Forget the instances of the render and put back the instances from before.
     *
     * @param  array<string, mixed>  $taken  The result of forget().
     */
    public function restore(array $taken): void
    {
        $before = $this->instances();
        $this->forgetAll();
        $this->clearFacades(array_keys(array_diff_key($before, $this->instances())));

        // Container::instance() fires the rebinding callbacks. The restore sets the old objects back without events.
        (function (array $taken): void {
            foreach ($taken as $abstract => $instance) {
                $this->instances[$abstract] = $instance;
            }
        })->call($this->app, $taken);

        $this->clearFacades(array_keys($taken));
    }

    private function forgetAll(): void
    {
        $this->app->forgetScopedInstances();

        foreach ($this->abstracts as $abstract) {
            $this->app->forgetInstance($this->app->getAlias($abstract));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function instances(): array
    {
        return (fn (): array => $this->instances)->call($this->app);
    }

    /**
     * A facade keeps its resolved instance under its accessor. The accessor is the abstract or its alias.
     *
     * @param  array<int, string>  $abstracts
     */
    private function clearFacades(array $abstracts): void
    {
        foreach (array_unique([...$abstracts, ...$this->abstracts]) as $abstract) {
            Facade::clearResolvedInstance($abstract);
        }
    }
}
