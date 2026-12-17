<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AddFavoriteRequest;
use App\Http\Requests\Api\PaginationRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\FavoriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Buyer favorites endpoints: list, add and remove favorite products.
 */
class FavoriteController extends Controller
{
    public function __construct(private readonly FavoriteService $favorites) {}

    public function index(PaginationRequest $request): AnonymousResourceCollection
    {
        $page = $this->favorites->products($request->user())
            ->simplePaginate($request->perPage())
            ->withQueryString();

        $page->getCollection()->each(fn (Product $product) => $product->setAttribute('is_favorite', true));

        return ProductResource::collection($page);
    }

    public function store(AddFavoriteRequest $request): ProductResource
    {
        $product = $this->favorites->add($request->user(), $request->integer('product_id'));

        return ProductResource::make($product);
    }

    public function destroy(Request $request, int $product): JsonResponse
    {
        $this->favorites->remove($request->user(), $product);

        return response()->json([
            'message' => 'تمت إزالة المنتج من المفضلة.',
            'data' => [
                'product_id' => $product,
                'is_favorite' => false,
            ],
        ]);
    }
}
