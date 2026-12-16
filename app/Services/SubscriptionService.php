<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\StoreStatus;
use App\Enums\SubscriptionRequestStatus;
use App\Enums\SubscriptionRequestType;
use App\Exceptions\BusinessException;
use App\Models\Store;
use App\Models\StoreApplication;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\Money;
use App\Support\Slug;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Monthly subscriptions paid in cash and confirmed manually by an administrator
 * (docs/03-ONBOARDING-SUBSCRIPTIONS.md).
 *
 * Lock order used everywhere a request is involved, to rule out deadlocks:
 * subscription_request -> store_application -> store.
 */
class SubscriptionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public static function isEnabled(): bool
    {
        return (bool) config('marketplace.subscriptions_enabled', false);
    }

    public function currentPlan(): ?SubscriptionPlan
    {
        return SubscriptionPlan::query()->active()->orderBy('id')->first();
    }

    /**
     * The plan new requests are quoted against. Refuses the seeded placeholder
     * price so a store can never be activated for free by accident.
     */
    public function billablePlan(): SubscriptionPlan
    {
        $plan = $this->currentPlan();

        if ($plan === null || ! $plan->hasRealPrice()) {
            throw BusinessException::conflict(
                'لم يُحدَّد سعر الاشتراك الشهري بعد. يجب على الإدارة ضبط السعر أولًا.',
                'PLAN_PRICE_NOT_SET',
            );
        }

        return $plan;
    }

    public function updatePlanPrice(SubscriptionPlan $plan, string $price, User $admin): void
    {
        DB::transaction(function () use ($plan, $price, $admin): void {
            $previous = $plan->price;
            $plan->price = Money::normalize($price);
            $plan->save();

            // Already quoted requests keep their snapshot (quoted_amount).
            $this->audit->record($admin, 'plan.price_updated', $plan, ['from' => $previous, 'to' => $plan->price]);
        });
    }

    /**
     * Called by MerchantOnboardingService inside the approval transaction.
     */
    public function openInitialRequest(StoreApplication $application): SubscriptionRequest
    {
        return $this->openRequest(SubscriptionRequestType::Initial, application: $application);
    }

    public function requestRenewal(Store $store): SubscriptionRequest
    {
        if (! self::isEnabled()) {
            throw BusinessException::conflict('نظام الاشتراكات معلّق حاليًا؛ الاستخدام مجاني لجميع المتاجر.', 'SUBSCRIPTIONS_DISABLED');
        }

        if ($store->isSuspended()) {
            throw BusinessException::forbidden('المتجر معلّق من قبل الإدارة. يرجى التواصل مع الدعم.', 'STORE_SUSPENDED');
        }

        try {
            return $this->openRequest(SubscriptionRequestType::Renewal, store: $store);
        } catch (UniqueConstraintViolationException) {
            // The unique index on open_store_id is the arbiter for concurrent clicks.
            throw BusinessException::conflict('يوجد طلب تجديد سابق بانتظار تأكيد القبض النقدي.', 'RENEWAL_ALREADY_REQUESTED');
        }
    }

    /**
     * Record that the cash for a request was received and open the paid period.
     *
     * Idempotent: confirming an already confirmed request returns it unchanged,
     * and the row lock makes two simultaneous confirmations run one after the
     * other, so exactly one subscription period (and one store) is ever created.
     */
    public function confirmCash(
        SubscriptionRequest $request,
        User $admin,
        string $amount,
        ?string $reference = null,
        ?string $notes = null,
    ): SubscriptionRequest {
        return DB::transaction(function () use ($request, $admin, $amount, $reference, $notes): SubscriptionRequest {
            $request = SubscriptionRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if ($request->isConfirmed()) {
                return $request;
            }

            if (! $request->isAwaitingCash()) {
                throw BusinessException::conflict('لا يمكن تأكيد القبض لطلب مرفوض.', 'REQUEST_NOT_AWAITING_CASH');
            }

            $store = $request->type === SubscriptionRequestType::Initial
                ? $this->activateStore($request)
                : Store::query()->lockForUpdate()->findOrFail($request->store_id);

            $period = $this->openPeriod($store, $request);

            $request->store_id = $store->getKey();
            $request->status = SubscriptionRequestStatus::Confirmed;
            $request->confirmed_amount = Money::normalize($amount);
            $request->confirmed_by = $admin->getKey();
            $request->confirmed_at = now();
            $request->cash_reference = $reference;
            $request->notes = $notes;
            $request->save();

            $this->audit->record($admin, 'subscription.cash_confirmed', $request, [
                'store_id' => $store->getKey(),
                'quoted_amount' => $request->quoted_amount,
                'confirmed_amount' => $request->confirmed_amount,
                'cash_reference' => $reference,
                'period' => [$period->starts_at->toIso8601String(), $period->ends_at->toIso8601String()],
            ]);

            return $request;
        });
    }

    /**
     * Decline an unpaid renewal. Paid periods are never touched. Initial
     * requests are declined by rejecting their application instead.
     */
    public function rejectRenewal(SubscriptionRequest $request, User $admin, ?string $notes = null): void
    {
        DB::transaction(function () use ($request, $admin, $notes): void {
            $request = SubscriptionRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if ($request->type !== SubscriptionRequestType::Renewal || ! $request->isAwaitingCash()) {
                throw BusinessException::conflict('لا يمكن رفض هذا الطلب في حالته الحالية.', 'REQUEST_NOT_AWAITING_CASH');
            }

            $request->status = SubscriptionRequestStatus::Rejected;
            $request->notes = $notes;
            $request->save();

            $this->audit->record($admin, 'subscription.renewal_rejected', $request, ['notes' => $notes]);
        });
    }

    private function openRequest(
        SubscriptionRequestType $type,
        ?StoreApplication $application = null,
        ?Store $store = null,
    ): SubscriptionRequest {
        $plan = $this->billablePlan();

        $request = new SubscriptionRequest;
        $request->type = $type;
        $request->store_application_id = $application?->getKey();
        $request->store_id = $store?->getKey();
        $request->plan_id = $plan->getKey();
        // Snapshot: later plan price changes never alter an issued request.
        $request->quoted_amount = $plan->price;
        $request->currency = $plan->currency;
        $request->status = SubscriptionRequestStatus::AwaitingCash;
        $request->save();

        return $request;
    }

    /**
     * Turn an approved application into the merchant's active store.
     */
    public function createStoreFromApplication(StoreApplication $application): Store
    {
        $store = new Store($application->only([
            'name', 'description', 'phone', 'logo_path', 'governorate_id', 'city', 'address_line',
        ]));
        $store->owner_user_id = $application->merchant_user_id;
        $store->slug = Slug::unique($application->name, 'store');
        $store->status = StoreStatus::Active;
        $store->activated_at = now();
        $store->save();

        $application->status = ApplicationStatus::Activated;
        $application->save();

        return $store;
    }

    /**
     * First activation: turn the approved application into the merchant's store.
     */
    private function activateStore(SubscriptionRequest $request): Store
    {
        $application = StoreApplication::query()->lockForUpdate()->findOrFail($request->store_application_id);

        if ($application->status !== ApplicationStatus::ApprovedAwaitingPayment) {
            throw BusinessException::conflict('طلب افتتاح المتجر ليس بانتظار الدفع.', 'APPLICATION_NOT_AWAITING_PAYMENT');
        }

        return $this->createStoreFromApplication($application);
    }

    /**
     * Append one calendar-month period (BR-072): it starts when the previous
     * confirmed period ends, or now if the store has lapsed, so periods never
     * overlap and unused days are never lost. The caller holds the store lock.
     */
    private function openPeriod(Store $store, SubscriptionRequest $request): Subscription
    {
        $now = now()->startOfSecond();
        $startsAt = $store->subscription_ends_at?->greaterThan($now)
            ? $store->subscription_ends_at->copy()
            : $now;

        $period = new Subscription;
        $period->store_id = $store->getKey();
        $period->subscription_request_id = $request->getKey();
        $period->starts_at = $startsAt;
        $period->ends_at = $startsAt->copy()->addMonthsNoOverflow($request->plan->duration_months);
        $period->save();

        $store->subscription_ends_at = $period->ends_at;
        $store->save();

        return $period;
    }
}
