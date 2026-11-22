<?php

namespace Isapp\SeoMcp\Tests\Statamic\Feature;

use ArrayObject;
use Closure;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\Support\Facades\View;
use Isapp\SeoMcp\Html\HtmlRenderer;
use Isapp\SeoMcp\Page\Data\PageRef;
use Isapp\SeoMcp\Statamic\StatamicHtmlRenderer;
use Isapp\SeoMcp\Statamic\Support\CurrentSite;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;
use ReflectionMethod;
use Statamic\Facades\Site;
use Statamic\StaticCaching\Cacher;
use Statamic\View\Antlers\Language\Runtime\GlobalRuntimeState;
use Statamic\View\Cascade;
use Throwable;

class StatamicHtmlRendererTest extends StatamicTestCase
{
    public function test_the_driver_binds_the_html_renderer(): void
    {
        $this->assertInstanceOf(StatamicHtmlRenderer::class, app(HtmlRenderer::class));
    }

    public function test_render_uses_the_entry_url_site_and_locale(): void
    {
        $html = app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'home-nl', 'nl'));

        $this->assertSame(200, $html->statusCode);
        $this->assertSame('http://localhost/nl/home', $html->url);
        $this->assertStringContainsString('current_url=http://localhost/nl/home', $html->html);
        $this->assertStringContainsString('locale=nl', $html->html);
    }

    public function test_render_uses_the_site_view_folder(): void
    {
        $nl = app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'home-nl', 'nl'));
        $en = app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'home', 'en'));

        $this->assertStringContainsString('site_view=nl', $nl->html);
        $this->assertStringNotContainsString('site_view=nl', $en->html);
        $this->assertStringContainsString('<title>Home</title>', $en->html);
        $this->assertStringContainsString('locale=en', $en->html);
    }

    public function test_non_published_entries_are_not_rendered(): void
    {
        foreach (['drafty' => 'pages', 'future-post' => 'blog', 'old-news' => 'news'] as $id => $type) {
            $this->assertNull(app(HtmlRenderer::class)->renderPage(new PageRef($type, $id, 'en')));
        }
    }

    public function test_a_missing_entry_is_not_rendered(): void
    {
        $this->assertNull(app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'missing', 'en')));
        $this->assertNull(app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'home', 'nl')));
    }

    public function test_state_is_restored_after_a_throwing_view(): void
    {
        // The fixture entry "broken-nl" uses an Antlers template with a layout. Its partial throws.
        $before = [app()->getLocale(), Site::current()->handle(), spl_object_id(request()), spl_object_id(app(Cascade::class))];

        $thrown = null;

        try {
            app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'broken-nl', 'nl'));
        } catch (Throwable $e) {
            $thrown = $e;
        }

        $this->assertNotNull($thrown, 'The broken template did not throw.');
        $this->assertStringContainsString('The broken fixture template throws.', $thrown->getMessage());
        $this->assertSame($before, [app()->getLocale(), Site::current()->handle(), spl_object_id(request()), spl_object_id(app(Cascade::class))]);

        // The template throws inside a layout render. Statamic sets these flags before the template renders.
        $this->assertFalse(GlobalRuntimeState::$containsLayout);
        $this->assertFalse(GlobalRuntimeState::$renderingLayout);
        $this->assertSame('', GlobalRuntimeState::$shareVariablesTemplateTrigger);
        $this->assertStringContainsString('<title>Home</title>', app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'home', 'en'))->html);
    }

    public function test_an_unset_current_site_follows_the_request_url_after_a_render(): void
    {
        $this->assertNull(CurrentSite::capture());

        app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'home', 'en'));

        $this->assertNull(CurrentSite::capture());
        $this->app->instance('request', Request::create('http://localhost/nl/about'));
        $this->assertSame('nl', Site::current()->handle());
    }

    public function test_an_entry_without_a_url_is_not_rendered(): void
    {
        // The collection "partial" has a route only for the en site. The entry is in the nl site.
        $this->assertNull(app(HtmlRenderer::class)->renderPage(new PageRef('partial', 'partial-nl', 'nl')));
    }

    public function test_the_other_render_state_is_restored(): void
    {
        $request = request();
        $finder = view()->getFinder();
        $before = [
            setlocale(LC_TIME, '0'),
            $this->toStringFormat(),
            $finder->getPaths(),
            $finder->getHints(),
            url()->current(),
            RequestFacade::getUri(),
        ];

        app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'home-nl', 'nl'));

        $this->assertSame($before, [
            setlocale(LC_TIME, '0'),
            $this->toStringFormat(),
            $finder->getPaths(),
            $finder->getHints(),
            url()->current(),
            RequestFacade::getUri(),
        ]);
        $this->assertSame($request, url()->getRequest());
        $this->assertSame($request, request());
    }

    public function test_no_static_cache_is_written(): void
    {
        config()->set('statamic.static_caching.strategy', 'half');

        app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'home', 'en'));

        $this->assertFalse(app(Cacher::class)->hasCachedPage(Request::create('http://localhost/home')));
    }

    public function test_a_redirect_entry_gives_its_status_and_its_own_url(): void
    {
        // The fixture entry "moved" redirects to /about with status 301.
        $html = app(HtmlRenderer::class)->renderPage(new PageRef('pages', 'moved', 'en'));

        $this->assertSame(301, $html->statusCode);
        $this->assertSame('http://localhost/moved', $html->url);
        $this->assertStringNotContainsString('<title>About</title>', $html->html);
    }

    public function test_render_url_returns_null_ref(): void
    {
        $html = app(HtmlRenderer::class)->renderUrl('http://localhost/about');

        $this->assertNull($html->ref);
        $this->assertSame(200, $html->statusCode);
        $this->assertSame('http://localhost/about', $html->url);
        $this->assertStringContainsString('<title>About</title>', $html->html);

        $this->assertNull(app(HtmlRenderer::class)->renderUrl('http://localhost/unknown'));
        $this->assertNull(app(HtmlRenderer::class)->renderUrl('http://localhost/drafty'));
    }

    public function test_each_render_starts_with_fresh_scoped_instances(): void
    {
        // A scoped accumulator, as the JSON-LD collector of a site. Each view render adds a line to it.
        $this->app->scoped('test.render-log', fn () => new ArrayObject);
        $outer = app('test.render-log');
        $outer->append('outer');

        $firstSeen = $this->recordFirstSeenCount(fn () => app('test.render-log'));

        app(HtmlRenderer::class)->renderUrl('http://localhost/home');
        $firstSeen->index = 2;
        app(HtmlRenderer::class)->renderUrl('http://localhost/about');

        $this->assertSame([1 => 0, 2 => 0], $firstSeen->counts, 'A render saw the scoped instance of an earlier render.');
        $this->assertSame($outer, app('test.render-log'));
        $this->assertSame(['outer'], $outer->getArrayCopy());
    }

    public function test_each_render_starts_with_fresh_configured_singletons(): void
    {
        // A singleton behind a facade, as the artesaos/seotools meta tags. The config names it.
        config()->set('seo-mcp.statamic.render.forget_instances', ['test.page-meta']);
        $this->app->singleton('test.page-meta', fn () => new ArrayObject);
        $facade = new class extends Facade
        {
            protected static function getFacadeAccessor(): string
            {
                return 'test.page-meta';
            }
        };
        $outer = $facade::getFacadeRoot();
        $outer->append('outer');

        $firstSeen = $this->recordFirstSeenCount(fn () => $facade::getFacadeRoot());

        app(HtmlRenderer::class)->renderUrl('http://localhost/home');
        $firstSeen->index = 2;
        app(HtmlRenderer::class)->renderUrl('http://localhost/about');

        $this->assertSame([1 => 0, 2 => 0], $firstSeen->counts, 'A render saw the singleton of an earlier render.');
        $this->assertSame($outer, app('test.page-meta'));
        $this->assertSame($outer, $facade::getFacadeRoot());
        $this->assertSame(['outer'], $outer->getArrayCopy());
    }

    /**
     * Add a view composer that appends a line to the accumulator for each view.
     * The result keeps the count that the first view of each render saw. The test sets the render index.
     *
     * @param  Closure(): ArrayObject<int, string>  $accumulator
     */
    private function recordFirstSeenCount(Closure $accumulator): object
    {
        $firstSeen = new class
        {
            public int $index = 1;

            /** @var array<int, int> */
            public array $counts = [];
        };

        View::composer('*', function (ViewContract $view) use ($firstSeen, $accumulator): void {
            $log = $accumulator();
            $firstSeen->counts[$firstSeen->index] ??= $log->count();
            $log->append($view->name());
        });

        return $firstSeen;
    }

    /**
     * Read the Carbon toStringFormat as Statamic\Http\Middleware\Localize does. Carbon has no getter for it.
     */
    private function toStringFormat(): mixed
    {
        $date = Date::now();

        return (new ReflectionMethod($date, 'getFactory'))->invoke($date)->getSettings()['toStringFormat'] ?? null;
    }
}
