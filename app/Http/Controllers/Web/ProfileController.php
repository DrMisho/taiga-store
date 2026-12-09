<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Services\AccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "My account" for merchants (M-W14) and administrators (A-W14). A user can
 * only ever edit their own account here; role and status are not editable.
 */
class ProfileController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function edit(Request $request): View
    {
        return view('shared.profile', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->accounts->updateProfile($request->user(), $request->validated());

        return back()->with('success', 'تم حفظ بيانات الحساب.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->accounts->changePassword(
            $request->user(),
            $request->validated('password'),
            keepSessionId: $request->session()->getId(),
        );

        return back()->with('success', 'تم تغيير كلمة المرور وتسجيل الخروج من الأجهزة الأخرى.');
    }
}
