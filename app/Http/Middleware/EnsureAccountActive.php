<?php

namespace App\Http\Middleware;

use App\Enums\Portal;
use App\Services\AccountService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Denies every authenticated request of a suspended account.
 *
 * Suspension already revokes tokens and sessions; this is the second line of
 * defence for anything that slipped through (e.g. a non-database session).
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isSuspended()) {
            return $next($request);
        }

        $exception = AccountService::suspended();

        if ($request->is('api/*')) {
            throw $exception;
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route(Portal::fromRequest($request)->route('login'))
            ->with('error', $exception->getMessage());
    }
}
