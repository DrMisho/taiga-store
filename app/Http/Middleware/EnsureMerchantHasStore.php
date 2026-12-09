<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A merchant without an activated store has nothing to manage yet: every
 * store screen sends them to their application's status page instead.
 */
class EnsureMerchantHasStore
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->store === null) {
            return redirect()->route('merchant.application.show');
        }

        return $next($request);
    }
}
