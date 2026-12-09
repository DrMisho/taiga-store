<?php

namespace App\Services;

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Store profile edits by the owner and administrative suspension.
 */
class StoreService
{
    public function __construct(
        private readonly MediaStorage $media,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{name: string, description?: string|null, phone: string, governorate_id: int, city: string, address_line: string}  $data
     */
    public function updateProfile(Store $store, array $data, ?UploadedFile $logo = null): void
    {
        // docs/06-WEB-SCREENS.md: M-W04 is write-disabled unless the store can sell.
        $store->ensureCanSell();

        $newLogo = $logo ? $this->media->store($logo, "stores/{$store->getKey()}/logo") : null;

        try {
            DB::transaction(function () use ($store, $data, $newLogo): void {
                $store->fill($data);

                if ($newLogo !== null) {
                    $this->media->deleteAfterCommit($store->logo_path);
                    $store->logo_path = $newLogo;
                }

                $store->save();
            });
        } catch (Throwable $exception) {
            $this->media->delete($newLogo);

            throw $exception;
        }
    }

    /**
     * Hides the store and blocks new orders immediately. Existing orders are
     * kept and are handled by the administration (docs/01-ROLES-PERMISSIONS.md).
     */
    public function suspend(Store $store, User $admin, ?string $reason = null): void
    {
        $this->changeStatus($store, StoreStatus::Suspended, $admin, 'store.suspended', $reason);
    }

    public function reactivate(Store $store, User $admin): void
    {
        $this->changeStatus($store, StoreStatus::Active, $admin, 'store.reactivated');
    }

    private function changeStatus(Store $store, StoreStatus $status, User $admin, string $action, ?string $reason = null): void
    {
        DB::transaction(function () use ($store, $status, $admin, $action, $reason): void {
            // Exclusive lock: waits for in-flight checkouts (which hold a shared
            // lock on the store) and makes later ones see the new status.
            $store = Store::query()->lockForUpdate()->findOrFail($store->getKey());

            if ($store->status === $status) {
                return;
            }

            $store->status = $status;
            $store->save();

            $this->audit->record($admin, $action, $store, array_filter(['reason' => $reason]));
        });
    }
}
