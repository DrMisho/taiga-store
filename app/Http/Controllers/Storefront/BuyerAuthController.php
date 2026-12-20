<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Buyer web storefront sign-in, self-registration (Buyer role only) and sign-out.
 */
class BuyerAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('storefront.auth.login');
    }

    public function login(LoginRequest $request, AccountService $accounts): RedirectResponse
    {
        $user = $accounts->authenticate(
            $request->validated('email'),
            $request->validated('password'),
            UserRole::Buyer,
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to($this->safeRedirectTarget($request));
    }

    public function showRegister(): View
    {
        return view('storefront.auth.register');
    }

    public function register(RegisterRequest $request, AccountService $accounts): RedirectResponse
    {
        $user = $accounts->register($request->validated(), UserRole::Buyer);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('storefront.home')->with('success', 'مرحبًا بك في تايغا ستور! تم إنشاء حسابك بنجاح.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('storefront.home')->with('status', 'تم تسجيل الخروج بنجاح.');
    }

    /**
     * Never honour intended URLs pointing to /admin, /merchant, or an external host.
     */
    private function safeRedirectTarget(Request $request): string
    {
        $fallback = route('storefront.home');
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

        if (
            $path === '/admin' || str_starts_with($path, '/admin/')
            || $path === '/merchant' || str_starts_with($path, '/merchant/')
            || $path === '/login' || $path === '/register' || $path === '/logout'
        ) {
            return $fallback;
        }

        return $intended;
    }
}
