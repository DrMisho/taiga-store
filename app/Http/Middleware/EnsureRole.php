<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Restricts a route group to one role: `role:super_admin`, `role:merchant`
 * or `role:buyer`. Runs after authentication.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if ($request->user()?->role->value !== $role) {
            throw new AccessDeniedHttpException('ليست لديك صلاحية الوصول إلى هذه الصفحة.');
        }

        return $next($request);
    }
}
