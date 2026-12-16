<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\SubscriptionRequestStatus;
use App\Exceptions\BusinessException;
use App\Models\StoreApplication;
use App\Models\SubscriptionRequest;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\MediaStorage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Store application review (docs/03-ONBOARDING-SUBSCRIPTIONS.md, section 1).
 */
class MerchantOnboardingService
{
    public function __construct(
        private readonly MediaStorage $media,
        private readonly SubscriptionService $subscriptions,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{name: string, description?: string|null, phone: string, governorate_id: int, city: string, address_line: string}  $data
     */
    public function submit(User $merchant, array $data, ?UploadedFile $logo = null): StoreApplication
    {
        if ($this->hasBlockingApplication($merchant)) {
            throw $this->alreadyApplied();
        }

        $logoPath = $logo ? $this->media->store($logo, "applications/{$merchant->getKey()}/logo") : null;

        try {
            $application = new StoreApplication($data);
            $application->merchant_user_id = $merchant->getKey();
            $application->logo_path = $logoPath;
            $application->status = ApplicationStatus::PendingReview;
            $application->save();

            return $application;
        } catch (Throwable $exception) {
            $this->media->delete($logoPath);

            // Two submissions raced: the unique index on open_merchant_id let one through.
            throw $exception instanceof UniqueConstraintViolationException ? $this->alreadyApplied() : $exception;
        }
    }

    public function approve(StoreApplication $application, User $admin): StoreApplication
    {
        return DB::transaction(function () use ($application, $admin): StoreApplication {
            $subscriptionsEnabled = SubscriptionService::isEnabled();

            // Keep the same lock order as reject/confirmCash when closing any legacy open request.
            $legacyRequest = ! $subscriptionsEnabled
                ? SubscriptionRequest::query()
                    ->where('store_application_id', $application->getKey())
                    ->awaitingCash()
                    ->lockForUpdate()
                    ->first()
                : null;

            $application = StoreApplication::query()->lockForUpdate()->findOrFail($application->getKey());

            $canApprove = $subscriptionsEnabled
                ? $application->status === ApplicationStatus::PendingReview
                : in_array($application->status, [ApplicationStatus::PendingReview, ApplicationStatus::ApprovedAwaitingPayment], true);

            if (! $canApprove) {
                throw BusinessException::conflict('تمت معالجة هذا الطلب مسبقًا.', 'APPLICATION_ALREADY_REVIEWED');
            }

            $application->rejection_reason = null;
            $application->reviewed_by = $admin->getKey();
            $application->reviewed_at = now();

            if (! $subscriptionsEnabled) {
                $store = $this->subscriptions->createStoreFromApplication($application);

                if ($legacyRequest !== null) {
                    $legacyRequest->status = SubscriptionRequestStatus::Rejected;
                    $legacyRequest->notes = 'تم تفعيل المتجر مجانًا أثناء تعليق نظام الاشتراكات.';
                    $legacyRequest->save();
                }

                $this->audit->record($admin, 'application.approved', $application, [
                    'store_id' => $store->getKey(),
                ]);

                return $application;
            }

            $application->status = ApplicationStatus::ApprovedAwaitingPayment;
            $application->save();

            $request = $this->subscriptions->openInitialRequest($application);

            $this->audit->record($admin, 'application.approved', $application, [
                'subscription_request_id' => $request->getKey(),
                'quoted_amount' => $request->quoted_amount,
            ]);

            return $application;
        });
    }

    public function reject(StoreApplication $application, User $admin, string $reason): StoreApplication
    {
        return DB::transaction(function () use ($application, $admin, $reason): StoreApplication {
            // Request first, then application: the same order confirmCash uses.
            $pendingRequest = SubscriptionRequest::query()
                ->where('store_application_id', $application->getKey())
                ->awaitingCash()
                ->lockForUpdate()
                ->first();

            $application = StoreApplication::query()->lockForUpdate()->findOrFail($application->getKey());

            if (! $application->status->canBeRejected()) {
                throw BusinessException::conflict('لا يمكن رفض هذا الطلب في حالته الحالية.', 'APPLICATION_ALREADY_REVIEWED');
            }

            $application->status = ApplicationStatus::Rejected;
            $application->rejection_reason = $reason;
            $application->reviewed_by = $admin->getKey();
            $application->reviewed_at = now();
            $application->save();

            if ($pendingRequest !== null) {
                $pendingRequest->status = SubscriptionRequestStatus::Rejected;
                $pendingRequest->notes = 'رُفض طلب افتتاح المتجر.';
                $pendingRequest->save();
            }

            $this->audit->record($admin, 'application.rejected', $application, ['reason' => $reason]);

            return $application;
        });
    }

    /**
     * A merchant may re-apply only after a rejection (one store per merchant).
     */
    public function hasBlockingApplication(User $merchant): bool
    {
        return $merchant->store()->exists()
            || $merchant->storeApplications()->where('status', '!=', ApplicationStatus::Rejected)->exists();
    }

    private function alreadyApplied(): BusinessException
    {
        return BusinessException::conflict('لديك طلب افتتاح متجر قائم بالفعل.', 'APPLICATION_EXISTS');
    }
}
