<?php

namespace Isapp\SeoMcp\Statamic;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonInterval;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\View\FileViewFinder;
use Isapp\SeoMcp\Html\Data\RenderedHtml;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Page\Data\PageStatus;
use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Isapp\SeoMcp\Statamic\Sitemap\SitemapUrlMapper;
use Isapp\SeoMcp\Statamic\Support\CurrentSite;
use Isapp\SeoMcp\Statamic\Support\EntryFinder;
use Isapp\SeoMcp\Statamic\Support\FreshInstances;
use ReflectionMethod;
use Statamic\Entries\Entry;
use Statamic\Facades\Site;
use Statamic\Http\Responses\DataResponse;
use Statamic\Statamic;
use Statamic\View\Antlers\Language\Runtime\GlobalRuntimeState;
use Statamic\View\Cascade;
use Statamic\View\State\StateManager;

/**
 * Renders a Statamic entry in the current PHP process, as the site renders it.
 *
 * The render does not go through the HTTP kernel. So the statamic.web middleware does not run.
 * The static cache middleware does not write a page, and the render uses no live preview token.
 * The renderer does the steps of the Localize and AddViewPaths middleware itself.
 * It restores the state that it changes, also when the view throws an exception.
 * Each render starts with new scoped instances and new instances of the singletons in
 * seo-mcp.statamic.render.forget_instances. After the render, the instances from before come back.
 *
 * Known residuals:
 * - The nocache session keeps the cascade of the last render.
 * - The render request has no session.
 */
class StatamicHtmlRenderer implements HtmlRenderer
{
    public function __construct(
        private EntryFinder $finder,
        private EntryLocaleResolver $resolver,
        private SitemapUrlMapper $urls,
    ) {}

    /**
     * Render a published entry. A missing entry or an entry that is not published gives null.
     *
     * A redirect entry gives its redirect status code and the redirect response content.
     * The renderer does not follow the redirect.
     */
    public function renderPage(PageRef $ref): ?RenderedHtml
    {
        $entry = $this->finder->find($ref);

        if ($entry === null || $this->finder->status($entry) !== PageStatus::Published) {
            return null;
        }

        // For a redirect entry, absoluteUrl() gives the redirect target. The render uses the URL of the entry itself.
        $url = (string) $entry->absoluteUrlWithoutRedirect();

        // An entry with no route for its site has no URL. The site does not render it.
        if ($url === '') {
            return null;
        }

        $response = $this->inRenderState($entry, $url, fn (Request $request) => (new DataResponse($entry))->toResponse($request));

        return new RenderedHtml(
            ref: $ref,
            url: $url,
            status: PageStatus::Published,
            statusCode: $response->getStatusCode(),
            renderedAt: CarbonImmutable::now(),
            html: (string) $response->getContent(),
        );
    }

    /**
     * Render the entry at the URL. The result has no ref, as the contract says.
     */
    public function renderUrl(string $url): ?RenderedHtml
    {
        $ref = $this->urls->ref($url);
        $rendered = $ref === null ? null : $this->renderPage($ref);

        if ($rendered !== null) {
            $rendered->ref = null;
        }

        return $rendered;
    }

    /**
     * Run the callback with the request, site, locale and view paths of the entry.
     *
     * @template TResult
     *
     * @param  Closure(Request): TResult  $render
     * @return TResult
     */
    private function inRenderState(Entry $entry, string $url, Closure $render): mixed
    {
        $site = $entry->site();
        // The render request must stay without a route. Then StaticCaching\Middleware\Cache::isBeingUsedOnCurrentRoute() gives false.
        // So @nocache and {{ nocache }} render inline and write no nocache region.
        $request = Request::create($url, 'GET');
        $urlGenerator = url();
        $viewFinder = view()->getFinder();

        // The renderer keeps the Cascade singleton and changes only its request and site.
        // Statamic\View\View also calls withSite() on the singleton.
        // A new Cascade instance is not safe. The Antlers engine is a singleton.
        // Its parser keeps a reference to the old Cascade instance.
        // Statamic and the project also add hydrated() callbacks to the old instance, for example for the nocache session.
        // A render changes the data, the content and the sections of the Cascade.
        // The renderer copies all the Cascade properties first. It sets them back in the finally block.
        $cascade = app(Cascade::class);
        $cascadeState = (fn () => get_object_vars($this))->call($cascade);

        $previousRequest = app('request');
        $previousUrlRequest = $urlGenerator->getRequest();
        $previousSite = CurrentSite::capture();
        $previousTimeLocale = setlocale(LC_TIME, '0');
        $previousAppLocale = app()->getLocale();
        $previousToStringFormat = $this->toStringFormat();
        $previousViewPaths = $viewFinder instanceof FileViewFinder ? $viewFinder->getPaths() : [];
        $previousViewHints = $viewFinder instanceof FileViewFinder ? $viewFinder->getHints() : [];

        // One request can render many pages, for example a hub audit of the sitemap.
        // Each render gets new scoped instances and new instances of the configured singletons.
        $freshInstances = new FreshInstances(app(), $this->forgetInstances());
        $takenInstances = $freshInstances->forget();

        $rendered = false;

        try {
            $this->setRequest($request);
            $urlGenerator->setRequest($request);
            Site::setCurrent($site->handle());
            $cascade->withRequest($request)->withSite($site);

            // The steps of Statamic\Http\Middleware\Localize. The app locale comes from the EntryLocaleResolver.
            setlocale(LC_TIME, $site->locale());
            app()->setLocale($this->resolver->locale($entry));
            Date::setToStringFormat(function (CarbonInterface|CarbonInterval $date) {
                if ($date instanceof CarbonInterval) {
                    return $date->forHumans();
                }

                return $date->copy()->setTimezone(Statamic::displayTimezone())->format(Statamic::dateFormat());
            });

            if ($viewFinder instanceof FileViewFinder) {
                $this->addSiteViewPaths($viewFinder, $site->handle(), $previousViewPaths, $previousViewHints);
            }

            $result = $render($request);
            $rendered = true;

            return $result;
        } finally {
            // Statamic clears the Antlers runtime state on ResponseCreated and RequestHandled.
            // After an exception, neither event fires before the next render in the same process.
            // So the renderer clears the state itself. resetState() does not clear $renderingLayout.
            if (! $rendered) {
                StateManager::resetState();
                GlobalRuntimeState::$renderingLayout = false;
            }

            if ($viewFinder instanceof FileViewFinder) {
                $viewFinder->setPaths($previousViewPaths);

                foreach ($previousViewHints as $namespace => $paths) {
                    $viewFinder->replaceNamespace($namespace, $paths);
                }

                // The finder cache keeps the view files of the site folders. Clear it, so that later renders find the views again.
                $viewFinder->flush();
            }

            Date::setToStringFormat($previousToStringFormat);
            // Application::setLocale() also sets config('app.locale') and the translator locale.
            app()->setLocale($previousAppLocale);
            if ($previousTimeLocale !== false) {
                setlocale(LC_TIME, $previousTimeLocale);
            }

            (function (array $state) {
                foreach ($state as $property => $value) {
                    $this->{$property} = $value;
                }
            })->call($cascade, $cascadeState);

            CurrentSite::restore($previousSite);
            $this->setRequest($previousRequest);
            $urlGenerator->setRequest($previousUrlRequest);
            $freshInstances->restore($takenInstances);
        }
    }

    /**
     * The container abstracts from seo-mcp.statamic.render.forget_instances.
     *
     * @return list<string>
     */
    private function forgetInstances(): array
    {
        $abstracts = (array) config('seo-mcp.statamic.render.forget_instances', []);

        return array_values(array_filter($abstracts, fn (mixed $abstract): bool => \is_string($abstract) && $abstract !== ''));
    }

    /**
     * Set the request instance as the HTTP kernel does. Clear the cached facade root, so that the Request facade sees it.
     */
    private function setRequest(Request $request): void
    {
        app()->instance('request', $request);
        RequestFacade::clearResolvedInstance();
    }

    /**
     * The steps of Statamic\Http\Middleware\AddViewPaths: put the site folder of each path in front of that path.
     *
     * @param  array<int, string>  $paths
     * @param  array<string, array<int, string>>  $hints
     */
    private function addSiteViewPaths(FileViewFinder $finder, string $site, array $paths, array $hints): void
    {
        $finder->setPaths($this->withSitePaths($paths, $site));

        foreach ($hints as $namespace => $namespacePaths) {
            $finder->replaceNamespace($namespace, $this->withSitePaths($namespacePaths, $site));
        }

        // The finder cache can keep a view file from before. Clear it, so that the site folder wins.
        $finder->flush();
    }

    /**
     * @param  array<int, string>  $paths
     * @return array<int, string>
     */
    private function withSitePaths(array $paths, string $site): array
    {
        $result = [];

        foreach ($paths as $path) {
            if (is_dir($path.'/'.$site)) {
                $result[] = $path.'/'.$site;
            }

            $result[] = $path;
        }

        return $result;
    }

    /**
     * Read the Carbon toStringFormat as Statamic\Http\Middleware\Localize does. Carbon has no getter for it.
     */
    private function toStringFormat(): string|Closure|null
    {
        $date = Date::now();

        return (new ReflectionMethod($date, 'getFactory'))->invoke($date)->getSettings()['toStringFormat'] ?? null;
    }
}
