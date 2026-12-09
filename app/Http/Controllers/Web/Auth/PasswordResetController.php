<?php

namespace App\Http\Controllers\Web\Auth;

use App\Enums\Portal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\AccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PasswordResetController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(ForgotPasswordRequest $request): RedirectResponse
    {
        $this->accounts->sendPasswordResetLink($request->validated('email'), Portal::fromRequest($request)->role());

        // The same message whether or not the address has an account.
        return back()->with('status', 'إذا كان البريد الإلكتروني مسجلًا لدينا فستصلك رسالة تتضمن رابط إعادة التعيين.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $portal = Portal::fromRequest($request);

        if (! $this->accounts->resetPassword($request->validated(), $portal->role())) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'رابط إعادة التعيين غير صالح أو منتهي الصلاحية.']);
        }

        return redirect()
            ->route($portal->route('login'))
            ->with('success', 'تم تغيير كلمة المرور. يمكنك تسجيل الدخول الآن.');
    }
}
