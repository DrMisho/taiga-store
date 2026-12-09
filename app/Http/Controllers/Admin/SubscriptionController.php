<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StoreStatus;
use App\Enums\SubscriptionRequestStatus;
use App\Enums\SubscriptionRequestType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfirmCashRequest;
use App\Http\Requests\Admin\PlanPriceRequest;
use App\Http\Requests\Admin\ReasonRequest;
use App\Models\Store;
use App\Models\SubscriptionRequest;
use App\Services\DashboardService;
use App\Services\SubscriptionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The monthly plan, cash receipts and renewals (A-W07), and the list of
 * stores whose subscription is about to end or has ended (A-W08).
 */
class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function index(Request $request, DashboardService $dashboard): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(SubscriptionRequestStatus::class)],
            'type' => ['nullable', Rule::enum(SubscriptionRequestType::class)],
        ]);

        return view('admin.subscriptions.index', [
            'plan' => $this->subscriptions->currentPlan(),
            'cashTotal' => $dashboard->confirmedCash(),
            'cashThisMonth' => $dashboard->confirmedCash(now()->startOfMonth()),
            'requests' => SubscriptionRequest::query()
                ->with(['store:id,name', 'application:id,name', 'confirmer:id,name', 'subscription'])
                // Without a filter the queue comes first: what still awaits cash.
                ->where('status', $filters['status'] ?? SubscriptionRequestStatus::AwaitingCash->value)
                ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
                ->orderByDesc('id')
                ->simplePaginate(config('marketplace.pagination.web'))
                ->withQueryString(),
        ]);
    }

    public function updatePlan(PlanPriceRequest $request): RedirectResponse
    {
        $plan = $this->subscriptions->currentPlan() ?? abort(404);

        $this->subscriptions->updatePlanPrice($plan, $request->price(), $request->user());

        return back()->with('success', 'تم تحديث سعر الخطة. يسري السعر الجديد على الطلبات القادمة فقط.');
    }

    public function confirm(ConfirmCashRequest $request, SubscriptionRequest $subscriptionRequest): RedirectResponse
    {
        $this->subscriptions->confirmCash(
            $subscriptionRequest,
            $request->user(),
            $request->amount(),
            $request->validated('cash_reference'),
            $request->validated('notes'),
        );

        return back()->with('success', 'تم تأكيد استلام المبلغ وتفعيل فترة الاشتراك.');
    }

    public function reject(ReasonRequest $request, SubscriptionRequest $subscriptionRequest): RedirectResponse
    {
        $this->subscriptions->rejectRenewal($subscriptionRequest, $request->user(), $request->reason());

        return back()->with('success', 'تم رفض طلب التجديد.');
    }

    public function expiring(): View
    {
        $soon = now()->addDays(config('marketplace.limits.expiring_soon_days'));

        // Both lists are range scans on the (status, subscription_ends_at) index.
        $stores = fn () => Store::query()
            ->where('status', StoreStatus::Active)
            ->with(['owner:id,name,phone', 'subscriptionRequests' => fn ($requests) => $requests->awaitingCash()]);

        return view('admin.subscriptions.expiring', [
            'expiring' => $stores()->whereBetween('subscription_ends_at', [now(), $soon])->orderBy('subscription_ends_at')->limit(200)->get(),
            'expired' => $stores()->where('subscription_ends_at', '<=', now())->orderByDesc('subscription_ends_at')->simplePaginate(config('marketplace.pagination.web')),
        ]);
    }
}
