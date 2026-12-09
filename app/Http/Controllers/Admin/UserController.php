<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReasonRequest;
use App\Models\User;
use App\Services\UserModerationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Users and buyers (A-W05, A-W06). Accounts can be suspended or reactivated;
 * roles cannot be changed and administrators cannot be created here.
 */
class UserController extends Controller
{
    public function __construct(private readonly UserModerationService $moderation) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
        ]);

        return view('admin.users.index', [
            'users' => User::query()
                ->searchPrefix($filters['q'] ?? null, ['name', 'email', 'phone'])
                ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->orderByDesc('id')
                ->simplePaginate(config('marketplace.pagination.web'))
                ->withQueryString(),
        ]);
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->load('store:id,owner_user_id,name,status'),
            'ordersCount' => $user->storeOrders()->count(),
            'recentOrders' => $user->storeOrders()->with('store:id,name')->orderByDesc('id')->limit(8)->get(),
            'ticketsCount' => $user->supportTickets()->count(),
        ]);
    }

    public function suspend(ReasonRequest $request, User $user): RedirectResponse
    {
        $this->moderation->suspend($user, $request->user(), $request->reason());

        return back()->with('success', 'تم تعليق الحساب وإنهاء جميع جلساته.');
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        $this->moderation->reactivate($user, $request->user());

        return back()->with('success', 'تمت إعادة تنشيط الحساب.');
    }
}
