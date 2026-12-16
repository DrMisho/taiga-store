<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReasonRequest;
use App\Models\StoreApplication;
use App\Services\MerchantOnboardingService;
use App\Services\SubscriptionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Merchant applications (A-W03): review, approve (which opens the cash
 * request) or reject with a reason.
 */
class ApplicationController extends Controller
{
    public function __construct(private readonly MerchantOnboardingService $onboarding) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
        ]);

        return view('admin.applications.index', [
            'applications' => StoreApplication::query()
                ->with(['merchant:id,name,phone', 'governorate'])
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->orderByDesc('id')
                ->simplePaginate(config('marketplace.pagination.web'))
                ->withQueryString(),
        ]);
    }

    public function show(StoreApplication $application): View
    {
        return view('admin.applications.show', [
            'application' => $application->load(['merchant', 'governorate', 'reviewer:id,name', 'subscriptionRequest']),
        ]);
    }

    public function approve(Request $request, StoreApplication $application): RedirectResponse
    {
        $this->onboarding->approve($application, $request->user());

        $message = SubscriptionService::isEnabled()
            ? 'تم قبول الطلب وفتح طلب القبض النقدي للاشتراك الأول.'
            : 'تم قبول الطلب وتفعيل المتجر بنجاح.';

        return back()->with('success', $message);
    }

    public function reject(ReasonRequest $request, StoreApplication $application): RedirectResponse
    {
        $this->onboarding->reject($application, $request->user(), $request->reason());

        return back()->with('success', 'تم رفض الطلب وإبلاغ التاجر بالسبب.');
    }
}
