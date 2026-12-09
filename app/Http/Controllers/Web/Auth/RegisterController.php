<?php

namespace App\Http\Controllers\Web\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Merchant self-registration (M-W01). It creates an account only; a store
 * exists after the application is approved and the first cash payment is
 * confirmed. There is no such form for administrators.
 */
class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, AccountService $accounts): RedirectResponse
    {
        Auth::login($accounts->register($request->validated(), UserRole::Merchant));

        $request->session()->regenerate();

        return redirect()->route('merchant.application.show');
    }
}
