<?php

use App\Enums\Portal;
use App\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureMerchantHasStore;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSubscriptionsEnabled;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->api(prepend: [ForceJsonResponse::class]);

        $middleware->alias([
            'role' => EnsureRole::class,
            'active' => EnsureAccountActive::class,
            'store' => EnsureMerchantHasStore::class,
            'subscriptions' => EnsureSubscriptionsEnabled::class,
        ]);

        // Role and account checks run before route-model binding, so a user
        // without access gets 403 for every id and cannot probe which exist.
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureRole::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureAccountActive::class);

        // Each portal and the buyer storefront have their own sign-in and landing pages.
        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('admin', 'admin/*')) {
                return route('admin.login');
            }

            if ($request->is('merchant', 'merchant/*')) {
                return route('merchant.login');
            }

            return route('storefront.login');
        });
        $middleware->redirectUsersTo(function (Request $request): string {
            $portal = Portal::forRole($request->user()->role);

            return $portal !== null
                ? route($portal->route('dashboard'))
                : route('storefront.home');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(new ApiExceptionRenderer);

        // Portal forms: a throttled submission returns to the form with a
        // message instead of a bare 429 page.
        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson() || $request->isMethod('GET')) {
                return null;
            }

            $seconds = (int) ($exception->getHeaders()['Retry-After'] ?? 60);

            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'current_password']))
                ->with('error', "محاولات كثيرة جدًا. يرجى الانتظار {$seconds} ثانية ثم المحاولة مجددًا.");
        });
    })->create();
