<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\FavoriteService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Buyer web favorites (wishlist) page and toggle action.
 */
class BuyerFavoriteController extends Controller
{
    public function __construct(private readonly FavoriteService $favorites) {}

    public function index(Request $request): View
    {
        $products = $this->favorites->products($request->user())
            ->simplePaginate(16)
            ->withQueryString();

        foreach ($products->getCollection() as $product) {
            $product->setAttribute('is_favorite', true);
        }

        return view('storefront.favorites.index', [
            'products' => $products,
        ]);
    }

    public function toggle(Request $request, int $product): RedirectResponse
    {
        $buyer = $request->user();

        if ($this->favorites->remove($buyer, $product)) {
            return back()->with('status', 'تمت إزالة المنتج من المفضلة.');
        }

        $this->favorites->add($buyer, $product);

        return back()->with('success', 'تمت إضافة المنتج إلى المفضلة.');
    }
}
