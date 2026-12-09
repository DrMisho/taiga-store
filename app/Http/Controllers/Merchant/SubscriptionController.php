<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Subscription status and renewal (M-W12). Payment is cash, outside the
 * platform: the merchant asks for a renewal and the administration confirms
 * it once the cash is received.
 */
class SubscriptionController extends Controller
{
    public function index(Request $request, SubscriptionService $subscriptions, Settings $settings): View
    {
        $store = $request->user()->store;

        return view('merchant.subscription.index', [
            'store' => $store,
            'plan' => $subscriptions->currentPlan(),
            'openRequest' => $store->subscriptionRequests()->awaitingCash()->first(),
            'periods' => $store->subscriptions()->with('request:id,type,confirmed_amount,currency,confirmed_at')->orderByDesc('id')->limit(24)->get(),
            'supportPhone' => $settings->supportPhone(),
        ]);
    }

    public function renew(Request $request, SubscriptionService $subscriptions): RedirectResponse
    {
        $subscriptions->requestRenewal($request->user()->store);

        return back()->with('success', 'تم إرسال طلب التجديد. سيُفعَّل بعد تأكيد الإدارة لاستلام المبلغ نقدًا.');
    }
}
