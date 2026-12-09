<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TaxonomyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CatalogFilterRequest;
use App\Http\Resources\BannerResource;
use App\Http\Resources\GovernorateResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StoreResource;
use App\Http\Resources\TaxonomyResource;
use App\Models\Governorate;
use App\Services\CatalogService;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public, unauthenticated browsing (docs/07-MOBILE-API.md, section 3).
 */
class MarketplaceController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function settings(Settings $settings): JsonResponse
    {
        return response()->json(['data' => [
            'marketplace_name' => $settings->marketplaceName(),
            'support_phone' => $settings->supportPhone(),
            'currency' => $settings->currency(),
        ]]);
    }

    public function governorates(): AnonymousResourceCollection
    {
        return GovernorateResource::collection(Governorate::query()->active()->orderBy('name_ar')->get());
    }

    /**
     * Active categories or tags, depending on the route.
     */
    public function taxonomies(TaxonomyType $type): AnonymousResourceCollection
    {
        return TaxonomyResource::collection(
            $type->modelClass()::query()->active()->orderBy('name')->get(['id', 'name', 'slug']),
        );
    }

    public function home(): JsonResponse
    {
        return response()->json(['data' => [
            'banners' => BannerResource::collection($this->catalog->banners()),
            'latest_products' => ProductResource::collection($this->catalog->latestProducts()),
            'categories' => TaxonomyResource::collection($this->catalog->categories()),
        ]]);
    }

    public function banners(): AnonymousResourceCollection
    {
        return BannerResource::collection($this->catalog->banners());
    }

    public function products(CatalogFilterRequest $request): AnonymousResourceCollection
    {
        return ProductResource::collection(
            $this->catalog->products($request->validated())->simplePaginate($request->perPage())->withQueryString(),
        );
    }

    public function product(int $product): ProductResource
    {
        return ProductResource::make($this->catalog->product($product));
    }

    public function stores(CatalogFilterRequest $request): AnonymousResourceCollection
    {
        return StoreResource::collection(
            $this->catalog->stores($request->validated())->simplePaginate($request->perPage())->withQueryString(),
        );
    }

    public function store(int $store): StoreResource
    {
        return StoreResource::make($this->catalog->store($store));
    }

    public function storeProducts(CatalogFilterRequest $request, int $store): AnonymousResourceCollection
    {
        // 404 for a hidden store instead of an empty list.
        $store = $this->catalog->store($store);

        return ProductResource::collection(
            $this->catalog->products([...$request->validated(), 'store_id' => $store->getKey()])
                ->simplePaginate($request->perPage())
                ->withQueryString(),
        );
    }
}
