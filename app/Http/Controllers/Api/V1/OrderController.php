<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CheckoutRequest;
use App\Http\Requests\Api\PaginationRequest;
use App\Http\Resources\CheckoutGroupResource;
use App\Http\Resources\StoreOrderResource;
use App\Models\CheckoutGroup;
use App\Models\StoreOrder;
use App\Services\CheckoutService;
use App\Services\OrderTransitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Checkout and the buyer's own orders (docs/07-MOBILE-API.md, section 5).
 */
class OrderController extends Controller
{
    /** What a buyer sees of a store order, and of a whole purchase. */
    private const ORDER_RELATIONS = ['store:id,name,phone', 'items'];

    private const GROUP_RELATIONS = ['storeOrders.store:id,name,phone', 'storeOrders.items'];

    /**
     * Idempotent: repeating the request with the same Idempotency-Key returns
     * the purchase that was already created instead of a second one.
     */
    public function checkout(CheckoutRequest $request, CheckoutService $checkout): JsonResponse
    {
        $group = $checkout->checkout($request->user(), $request->payload(), $request->idempotencyKey());

        return CheckoutGroupResource::make($group->load(self::GROUP_RELATIONS))->response()->setStatusCode(201);
    }

    public function index(PaginationRequest $request): AnonymousResourceCollection
    {
        return CheckoutGroupResource::collection(
            $request->user()->checkoutGroups()
                ->with(self::GROUP_RELATIONS)
                ->orderByDesc('id')
                ->simplePaginate($request->perPage()),
        );
    }

    public function show(CheckoutGroup $checkoutGroup): CheckoutGroupResource
    {
        $this->authorize('view', $checkoutGroup);

        return CheckoutGroupResource::make($checkoutGroup->load(self::GROUP_RELATIONS));
    }

    public function showStoreOrder(StoreOrder $storeOrder): StoreOrderResource
    {
        $this->authorize('view', $storeOrder);

        return StoreOrderResource::make($storeOrder->load([...self::ORDER_RELATIONS, 'histories']));
    }

    /**
     * Cancels this store's order only; the other orders of the same purchase
     * are not affected (BR-002, BR-042).
     */
    public function cancelStoreOrder(Request $request, StoreOrder $storeOrder, OrderTransitionService $transitions): StoreOrderResource
    {
        $this->authorize('view', $storeOrder);

        $order = $transitions->transition($storeOrder, OrderStatus::Cancelled, $request->user());

        return StoreOrderResource::make($order->load([...self::ORDER_RELATIONS, 'histories']));
    }
}
