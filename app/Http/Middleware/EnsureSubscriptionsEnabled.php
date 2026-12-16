<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps subscription screens and endpoints unreachable while the monthly
 * subscription system is suspended (free mode).
 */
class EnsureSubscriptionsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(SubscriptionService::isEnabled(), 404);

        return $next($request);
    }
}
