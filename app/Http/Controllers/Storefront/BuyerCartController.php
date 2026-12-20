<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Services\CartService;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Buyer web shopping cart, grouped by store so multi-store checkout is transparent.
 */
class BuyerCartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(Request $request): View
    {
        $items = $this->cart->items($request->user());
        $groups = $items->groupBy(fn (CartItem $item): int => $item->product->store_id);

        $availableItems = $items->filter(fn (CartItem $item): bool => $item->product->isPurchasable());
        $grandTotal = Money::sum(
            $availableItems->map(fn (CartItem $item): string => Money::multiply($item->product->effective_price, $item->quantity)),
        );
        $hasUnavailable = $availableItems->count() !== $items->count();

        return view('storefront.cart.index', [
            'items' => $items,
            'groups' => $groups,
            'grandTotal' => $grandTotal,
            'hasUnavailable' => $hasUnavailable,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maxQty = (int) config('marketplace.limits.cart_quantity', 99);
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['nullable', 'integer', 'min:1', "max:{$maxQty}"],
        ]);

        $this->cart->add($request->user(), (int) $data['product_id'], (int) ($data['quantity'] ?? 1));

        return back()->with('success', 'تمت إضافة المنتج إلى السلة.');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->authorize('manage', $cartItem);

        $maxQty = (int) config('marketplace.limits.cart_quantity', 99);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', "max:{$maxQty}"],
        ]);

        $this->cart->setQuantity($cartItem, (int) $data['quantity']);

        return redirect()->route('storefront.cart.index')->with('success', 'تم تحديث الكمية.');
    }

    public function destroy(CartItem $cartItem): RedirectResponse
    {
        $this->authorize('manage', $cartItem);

        $this->cart->remove($cartItem);

        return redirect()->route('storefront.cart.index')->with('status', 'تمت إزالة المنتج من السلة.');
    }
}
