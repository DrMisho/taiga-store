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

        return redirect()->intended(route($portal->route('dashboard')));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route(Portal::fromRequest($request)->route('login'));
    }
}
