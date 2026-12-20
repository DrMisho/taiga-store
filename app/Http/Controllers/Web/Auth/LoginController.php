<?php

namespace App\Http\Controllers\Web\Auth;

use App\Enums\Portal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Session sign-in for both portals. Each portal only accepts accounts of its
 * own role: an administrator cannot sign in at /merchant and vice versa.
 */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AccountService $accounts): RedirectResponse
    {
        $portal = Portal::fromRequest($request);

        $user = $accounts->authenticate($request->validated('email'), $request->validated('password'), $portal->role());

        Auth::login($user);

        // A fresh session id after authentication prevents session fixation.
        $request->session()->regenerate();

        return redirect()->to($this->safeRedirectTarget($request, $portal));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route(Portal::fromRequest($request)->route('login'));
    }

    /**
     * Honour Laravel's intended URL only when it belongs to the same host and
     * the portal the user just signed into; otherwise go straight to the
     * portal's own dashboard (prevents admins landing on /merchant with 403).
     */
    private function safeRedirectTarget(Request $request, Portal $portal): string
    {
        $fallback = route($portal->route('dashboard'));
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended) || $intended === '') {
            return $fallback;
        }

        $parts = parse_url($intended);

        if ($parts === false) {
            return $fallback;
        }

        if (isset($parts['host']) && strcasecmp($parts['host'], $request->getHost()) !== 0) {
            return $fallback;
        }

        $path = '/'.ltrim((string) ($parts['path'] ?? ''), '/');
        $prefix = '/'.$portal->value;

        if ($path !== $prefix && ! str_starts_with($path, $prefix.'/')) {
            return $fallback;
        }

        if ($path === $prefix.'/login' || $path === $prefix.'/logout') {
            return $fallback;
        }

        return $intended;
    }
}
