<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\CheckoutGroup;
use App\Models\Governorate;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Buyer web checkout (cash on delivery, atomic split into independent store orders).
 */
class BuyerCheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CheckoutService $checkout,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        $items = $this->cart->items($request->user());

        if ($items->isEmpty()) {
            return redirect()->route('storefront.cart.index')->with('error', 'سلتك فارغة حاليًا.');
        }

        if ($items->contains(fn (CartItem $item): bool => ! $item->product->isPurchasable())) {
            return redirect()->route('storefront.cart.index')->with('error', 'يوجد منتجات غير متاحة في السلة. يرجى إزالتها قبل إتمام الطلب.');
        }

        $groups = $items->groupBy(fn (CartItem $item): int => $item->product->store_id);
        $grandTotal = Money::sum(
            $items->map(fn (CartItem $item): string => Money::multiply($item->product->effective_price, $item->quantity)),
        );
        $governorates = Governorate::query()->active()->orderBy('name_ar')->get(['id', 'name_ar']);

        return view('storefront.checkout.create', [
            'items' => $items,
            'groups' => $groups,
            'grandTotal' => $grandTotal,
            'governorates' => $governorates,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'governorate_id' => ['nullable', 'integer', Rule::exists('governorates', 'id')->where('is_active', true)],
            'buyer_note' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:64'],
            'expected_prices' => ['required', 'array', 'min:1'],
            'expected_prices.*.product_id' => ['required', 'integer', 'min:1'],
            'expected_prices.*.unit_price' => ['required', 'string'],
        ]);

        try {
            $group = $this->checkout->checkout($request->user(), [
                'source' => CheckoutService::SOURCE_CART,
                'expected_prices' => array_values($data['expected_prices']),
                'governorate_id' => isset($data['governorate_id']) ? (int) $data['governorate_id'] : null,
                'buyer_note' => filled($data['buyer_note'] ?? null) ? trim((string) $data['buyer_note']) : null,
            ], $data['idempotency_key']);
        } catch (BusinessException $exception) {
            return redirect()->route('storefront.cart.index')->with('error', $exception->getMessage());
        }

        return redirect()->route('storefront.checkout.success', $group);
    }

    public function success(CheckoutGroup $checkoutGroup): View
    {
        $this->authorize('view', $checkoutGroup);

        $checkoutGroup->load(['storeOrders.store:id,name,phone,city', 'storeOrders.items']);

        return view('storefront.checkout.success', [
            'group' => $checkoutGroup,
        ]);
    }
}
