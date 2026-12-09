<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Enums\Portal;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderTransitionRequest;
use App\Models\StoreOrder;
use App\Models\User;
use App\Services\OrderTransitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Store orders in both portals (M-W09/M-W10 and A-W10) with one set of
 * screens. The only difference is the scope: a merchant's queries always
 * start from their own store, an administrator's from all orders.
 */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'buyer_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $isAdmin = Portal::fromRequest($request) === Portal::Admin;

        $orders = $this->orders($request)
            ->when($isAdmin, fn ($query) => $query->with('store:id,name')
                ->when($filters['store_id'] ?? null, fn ($query, $id) => $query->where('store_id', $id))
                ->when($filters['buyer_id'] ?? null, fn ($query, $id) => $query->where('buyer_id', $id)))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, fn ($query, $term) => $this->search($query, $term, $isAdmin))
            ->orderByDesc('id')
            ->simplePaginate(config('marketplace.pagination.web'))
            ->withQueryString();

        return view('shared.orders.index', ['orders' => $orders]);
    }

    public function show(Request $request, StoreOrder $order, OrderTransitionService $transitions): View
    {
        $this->authorize('view', $order);

        $order->load(['items', 'histories.actor:id,name,role', 'store:id,name,phone', 'buyerGovernorate']);

        return view('shared.orders.show', [
            'order' => $order,
            'transitions' => $transitions->availableTransitions($order, $request->user()),
        ]);
    }

    public function transition(OrderTransitionRequest $request, StoreOrder $order, OrderTransitionService $transitions): RedirectResponse
    {
        $this->authorize('view', $order);

        $transitions->transition($order, $request->status(), $request->user(), $request->validated('note'));

        return back()->with('success', 'تم تحديث حالة الطلب.');
    }

    /**
     * @return HasMany<StoreOrder, *>|Builder<StoreOrder>
     */
    private function orders(Request $request): HasMany|Builder
    {
        return $request->user()->isAdmin()
            ? StoreOrder::query()
            : $request->user()->store->orders();
    }

    /**
     * An order number (SO-000201 or 201) is a primary-key lookup. Anything
     * else searches the buyer: within the merchant's own orders, or through
     * the indexed users table for the administrator.
     */
    private function search(HasMany|Builder $query, string $term, bool $isAdmin): void
    {
        if ($id = StoreOrder::idFromCode($term)) {
            $query->whereKey($id);

            return;
        }

        if ($isAdmin) {
            $query->whereIn('buyer_id', User::query()->select('id')->searchPrefix($term, ['name', 'phone', 'email']));

            return;
        }

        $query->searchContains($term, ['buyer_name_snapshot', 'buyer_phone_snapshot']);
    }
}
