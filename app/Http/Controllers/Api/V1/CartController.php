<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AddCartItemRequest;
use App\Http\Requests\Api\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Http\Request;

/**
 * Every action answers with the whole cart, so the app never has to
 * recompute totals or availability itself.
 */
class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(Request $request): CartResource
    {
        return CartResource::make($this->cart->items($request->user()));
    }

    public function store(AddCartItemRequest $request): CartResource
    {
        $this->cart->add($request->user(), $request->integer('product_id'), $request->integer('quantity'));

        return $this->index($request);
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem): CartResource
    {
        $this->authorize('manage', $cartItem);

        $this->cart->setQuantity($cartItem, $request->integer('quantity'));

        return $this->index($request);
    }

    public function destroy(Request $request, CartItem $cartItem): CartResource
    {
        $this->authorize('manage', $cartItem);

        $this->cart->remove($cartItem);

        return $this->index($request);
    }
}
