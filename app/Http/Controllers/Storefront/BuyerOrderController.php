<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\StoreOrder;
use App\Services\OrderTransitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Buyer web order history, tracking timeline, and pending-order cancellation.
 */
class BuyerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ]);

        $orders = $request->user()->storeOrders()
            ->with(['store:id,name,phone,logo_path', 'items'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('id')
            ->simplePaginate(15)
            ->withQueryString();

        return view('storefront.orders.index', [
            'orders' => $orders,
            'activeStatus' => $filters['status'] ?? null,
        ]);
    }

    public function show(StoreOrder $storeOrder): View
    {
        $this->authorize('view', $storeOrder);

        $storeOrder->load([
            'store:id,name,phone,city,address_line,logo_path',
            'buyerGovernorate:id,name_ar',
            'items',
            'histories.actor:id,name,role',
        ]);

        return view('storefront.orders.show', [
            'order' => $storeOrder,
        ]);
    }

    public function cancel(Request $request, StoreOrder $storeOrder, OrderTransitionService $transitions): RedirectResponse
    {
        $this->authorize('view', $storeOrder);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $transitions->transition(
            $storeOrder,
            OrderStatus::Cancelled,
            $request->user(),
            filled($data['note'] ?? null) ? trim((string) $data['note']) : null,
        );

        return redirect()->route('storefront.orders.show', $storeOrder)->with('status', 'تم إلغاء الطلب.');
    }
}
