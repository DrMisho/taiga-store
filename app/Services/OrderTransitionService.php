<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessException;
use App\Models\OrderStatusHistory;
use App\Models\StoreOrder;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * The only code path that changes a store order's status (BR-040..BR-043).
 *
 * The transition graph lives in OrderStatus; this service adds who may take
 * each step, applies it under a row lock and writes the history row.
 */
class OrderTransitionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Statuses this actor may move the order to right now. Drives the action
     * buttons in the portals so the UI and the server always agree.
     *
     * @return list<OrderStatus>
     */
    public function availableTransitions(StoreOrder $order, User $actor): array
    {
        return array_values(array_filter(
            $order->status->nextStatuses(),
            fn (OrderStatus $target): bool => $this->actorMay($order, $target, $actor),
        ));
    }

    public function transition(StoreOrder $order, OrderStatus $target, User $actor, ?string $note = null): StoreOrder
    {
        return DB::transaction(function () use ($order, $target, $actor, $note): StoreOrder {
            // Re-read under an exclusive lock: decisions are made on the current
            // row, so two simultaneous actions cannot both succeed.
            $order = StoreOrder::query()->lockForUpdate()->findOrFail($order->getKey());
            $previous = $order->status;

            if (! $previous->canTransitionTo($target) || ! $this->actorMay($order, $target, $actor)) {
                throw BusinessException::invalidOrderTransition();
            }

            $order->status = $target;
            $order->{$target->timestampColumn()} = now();

            if ($target === OrderStatus::Cancelled) {
                $order->cancelled_by = $actor->getKey();
            }

            $order->save();

            $history = new OrderStatusHistory;
            $history->store_order_id = $order->getKey();
            $history->actor_user_id = $actor->getKey();
            $history->from_status = $previous;
            $history->to_status = $target;
            $history->note = $note;
            $history->save();

            if ($actor->isAdmin()) {
                $this->audit->record($actor, 'order.status_overridden', $order, [
                    'from' => $previous->value,
                    'to' => $target->value,
                    'note' => $note,
                ]);
            }

            return $order;
        });
    }

    /**
     * Who may take which step (docs/01-ROLES-PERMISSIONS.md):
     *  - buyer: cancel their own order while it is still pending;
     *  - merchant: any graph step on their own store's orders, also after the
     *    subscription expired, but not while the store is suspended;
     *  - administrator: any graph step, as an audited emergency action.
     */
    private function actorMay(StoreOrder $order, OrderStatus $target, User $actor): bool
    {
        return match ($actor->role) {
            UserRole::SuperAdmin => true,
            UserRole::Merchant => $actor->store !== null
                && $actor->store->getKey() === $order->store_id
                && ! $actor->store->isSuspended(),
            UserRole::Buyer => $order->buyer_id === $actor->getKey()
                && $order->status === OrderStatus::Pending
                && $target === OrderStatus::Cancelled,
        };
    }
}
