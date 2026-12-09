<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\StoreProfileRequest;
use App\Models\Governorate;
use App\Services\MerchantOnboardingService;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Store opening application (M-W02): the form, then the status of the review
 * and of the first cash payment, including the reason when it was rejected.
 */
class ApplicationController extends Controller
{
    public function show(Request $request, MerchantOnboardingService $onboarding, Settings $settings): View|RedirectResponse
    {
        $merchant = $request->user();

        if ($merchant->store !== null) {
            return redirect()->route('merchant.dashboard');
        }

        return view('merchant.application.show', [
            'application' => $merchant->latestStoreApplication()->with(['governorate', 'subscriptionRequest'])->first(),
            'canApply' => ! $onboarding->hasBlockingApplication($merchant),
            'governorates' => Governorate::query()->active()->orderBy('name_ar')->pluck('name_ar', 'id'),
            'supportPhone' => $settings->supportPhone(),
        ]);
    }

    public function store(StoreProfileRequest $request, MerchantOnboardingService $onboarding): RedirectResponse
    {
        $onboarding->submit($request->user(), $request->profile(), $request->file('logo'));

        return redirect()
            ->route('merchant.application.show')
            ->with('success', 'تم إرسال طلبك، وستراجعه إدارة المنصة قريبًا.');
    }
}
