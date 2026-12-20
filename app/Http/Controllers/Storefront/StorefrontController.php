<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Governorate;
use App\Services\CatalogService;
use App\Services\FavoriteService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Public buyer storefront screens: home, catalog search & category browsing,
 * product details, stores directory, and store profile.
 */
class StorefrontController extends Controller
{
    public function __construct(
        private readonly CatalogService $catalog,
        private readonly FavoriteService $favorites,
    ) {}

    public function home(Request $request): View
    {
        $banners = $this->catalog->banners();
        $categories = $this->catalog->categories();
        $stores = $this->catalog->stores()
            ->withCount(['products' => fn ($query) => $query->where('status', \App\Enums\ProductStatus::Active)])
            ->limit(8)
            ->get();
        $latestProducts = $this->catalog->latestProducts();

        $this->favorites->attachFlags($latestProducts, $request->user());

        return view('storefront.home', [
            'banners' => $banners,
            'categories' => $categories,
            'stores' => $stores,
            'latestProducts' => $latestProducts,
        ]);
    }

    public function products(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'governorate_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', Rule::enum(ProductType::class)],
            'sort' => ['nullable', Rule::in(CatalogService::SORTS)],
        ]);

        $products = $this->catalog->products($filters)
            ->simplePaginate(16)
            ->withQueryString();

        $this->favorites->attachFlags($products->getCollection(), $request->user());

        $categories = $this->catalog->categories();
        $selectedCategory = ! empty($filters['category_id'])
            ? Category::query()->active()->with(['parent:id,name', 'activeChildren:id,parent_id,name'])->find((int) $filters['category_id'])
            : null;
        $governorates = Governorate::query()->active()->orderBy('name_ar')->get(['id', 'name_ar']);

        return view('storefront.products.index', [
            'products' => $products,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'governorates' => $governorates,
            'filters' => $filters,
        ]);
    }

    public function product(Request $request, int $product): View
    {
        $item = $this->catalog->product($product);

        $related = $this->catalog->products(['store_id' => $item->store_id])
            ->where('products.id', '!=', $item->id)
            ->limit(4)
            ->get();

        $this->favorites->attachFlags([$item, ...$related], $request->user());

        return view('storefront.products.show', [
            'product' => $item,
            'relatedProducts' => $related,
        ]);
    }

    public function stores(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'governorate_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $stores = $this->catalog->stores($filters)
            ->withCount(['products' => fn ($query) => $query->where('status', \App\Enums\ProductStatus::Active)])
            ->simplePaginate(16)
            ->withQueryString();

        $governorates = Governorate::query()->active()->orderBy('name_ar')->get(['id', 'name_ar']);

        return view('storefront.stores.index', [
            'stores' => $stores,
            'governorates' => $governorates,
            'filters' => $filters,
        ]);
    }

    public function store(Request $request, int $store): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', Rule::in(CatalogService::SORTS)],
        ]);

        $storeModel = $this->catalog->store($store);
        $productsCount = $this->catalog->products(['store_id' => $storeModel->id])->count();

        $products = $this->catalog->products([...$filters, 'store_id' => $storeModel->id])
            ->simplePaginate(16)
            ->withQueryString();

        $this->favorites->attachFlags($products->getCollection(), $request->user());

        return view('storefront.stores.show', [
            'store' => $storeModel,
            'productsCount' => $productsCount,
            'products' => $products,
            'filters' => $filters,
        ]);
    }
}
