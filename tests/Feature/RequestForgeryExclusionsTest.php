<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Router;
use Illuminate\Session\Middleware\StartSession;
use Tests\TestCase;

/**
 * Laravel 13 renamed its CSRF middleware to PreventRequestForgery. Excluding the
 * old name (ValidateCsrfToken) still loaded the new class, so the billing webhook
 * and cron endpoints would have answered 419 and the stateless Markdown routes
 * failed, because the new class sets a cookie through a session they don't start.
 * These routes must run without it, whatever it is called.
 */
class RequestForgeryExclusionsTest extends TestCase
{
    /** Endpoints that other servers or email links call without a CSRF token. */
    private const TOKENLESS_POSTS = [
        'billing.webhook', 'cron.digest', 'cron.external-sync', 'cron.alerts',
        'subscribe.unsubscribe.post', 'templates.updates.unsubscribe.post',
    ];

    /** Stateless reads: no session, no cookie, cacheable by the CDN. */
    private const STATELESS = ['policies.context', 'jurisdictions.context', 'obligations.context', 'controls.context', 'changes.context', 'changes.feed'];

    private function middlewareOf(string $name): array
    {
        $route = app('router')->getRoutes()->getByName($name);
        $this->assertNotNull($route, "route {$name} exists");

        return app(Router::class)->gatherRouteMiddleware($route);
    }

    public function test_token_less_endpoints_run_without_request_forgery_protection(): void
    {
        foreach (self::TOKENLESS_POSTS as $name) {
            $this->assertNotContains(PreventRequestForgery::class, $this->middlewareOf($name), $name);
        }
    }

    public function test_stateless_routes_run_without_session_or_request_forgery_protection(): void
    {
        foreach (self::STATELESS as $name) {
            $middleware = $this->middlewareOf($name);
            $this->assertNotContains(PreventRequestForgery::class, $middleware, $name);
            $this->assertNotContains(StartSession::class, $middleware, $name);
        }
    }

    public function test_an_ordinary_form_route_still_has_it(): void
    {
        $this->assertContains(PreventRequestForgery::class, $this->middlewareOf('subscribe.store'));
    }
}
