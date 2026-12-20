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
use App\Services\FavoriteService;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public, unauthenticated browsing (docs/07-MOBILE-API.md, section 3).
 */
class MarketplaceController extends Controller
{
    public function __construct(
        private readonly CatalogService $catalog,
        private readonly FavoriteService $favorites,
    ) {}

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
        if ($type === TaxonomyType::Category) {
            return TaxonomyResource::collection($this->catalog->categories());
        }

        return TaxonomyResource::collection(
            $type->modelClass()::query()->active()->orderBy('name')->get(['id', 'name', 'slug']),
        );
    }

    public function home(Request $request): JsonResponse
    {
        $banners = $this->catalog->banners();
        $latestProducts = $this->catalog->latestProducts();

        $this->favorites->attachFlags(
            [...$latestProducts, ...$banners->pluck('product')->filter()],
            $request->user('sanctum'),
        );

        return response()->json(['data' => [
            'banners' => BannerResource::collection($banners),
            'latest_products' => ProductResource::collection($latestProducts),
            'categories' => TaxonomyResource::collection($this->catalog->categories()),
        ]]);
    }

    public function banners(Request $request): AnonymousResourceCollection
    {
        $banners = $this->catalog->banners();
        $this->favorites->attachFlags($banners->pluck('product')->filter(), $request->user('sanctum'));

        return BannerResource::collection($banners);
    }

    public function products(CatalogFilterRequest $request): AnonymousResourceCollection
    {
        $page = $this->catalog->products($request->validated())
            ->simplePaginate($request->perPage())
            ->withQueryString();

        $this->favorites->attachFlags($page->getCollection(), $request->user('sanctum'));

        return ProductResource::collection($page);
    }

    public function product(Request $request, int $product): ProductResource
    {
        $item = $this->catalog->product($product);
        $this->favorites->attachFlags([$item], $request->user('sanctum'));

        return ProductResource::make($item);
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

        $page = $this->catalog->products([...$request->validated(), 'store_id' => $store->getKey()])
            ->simplePaginate($request->perPage())
            ->withQueryString();

        $this->favorites->attachFlags($page->getCollection(), $request->user('sanctum'));

        return ProductResource::collection($page);
    }
}
