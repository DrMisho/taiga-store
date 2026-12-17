<?php

namespace App\Http\Controllers\Merchant;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ExchangeRateService;
use App\Services\ProductService;
use App\Services\TaxonomyService;
use App\Support\ProductSpecifications;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The merchant's own products (M-W05, M-W06). Lists start from the merchant's
 * store; single products are authorised through ProductPolicy, so another
 * store's product id never works.
 */
class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $products,
        private readonly TaxonomyService $taxonomies,
        private readonly ExchangeRateService $exchangeRates,
        private readonly Settings $settings,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
            'type' => ['nullable', Rule::enum(ProductType::class)],
        ]);

        $products = $request->user()->store->products()
            ->select([...Product::SUMMARY_COLUMNS, 'sku'])
            ->with('category:id,name')
            ->searchContains($filters['q'] ?? null, ['title', 'sku'])
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->orderByDesc('id')
            ->simplePaginate(config('marketplace.pagination.web'))
            ->withQueryString();

        return view('merchant.products.index', [
            'products' => $products,
            'categories' => $this->categories(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $this->products->create(
            $request->user()->store,
            $this->data($request),
            $request->file('main_image'),
            $request->file('gallery', []),
        );

        return redirect()->route('merchant.products.index')->with('success', 'تمت إضافة المنتج.');
    }

    public function edit(Product $product): View
    {
        $this->authorize('manage', $product);

        return $this->form($product->load(['images', 'tags:id,name']));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('manage', $product);

        $this->products->update(
            $product,
            $this->data($request),
            $request->file('main_image'),
            $request->file('gallery', []),
            $request->removedImageIds(),
        );

        return redirect()->route('merchant.products.edit', $product)->with('success', 'تم حفظ تعديلات المنتج.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('manage', $product);

        $this->products->delete($product);

        return redirect()->route('merchant.products.index')->with('success', 'تم حذف المنتج.');
    }

    private function form(Product $product): View
    {
        return view('merchant.products.form', [
            'product' => $product,
            'categories' => $this->categories($product->category_id),
            'exchangeRate' => $this->exchangeRates->usdToSypRate(),
            'platformCurrency' => $this->settings->currency(),
            'specificationGroups' => ProductSpecifications::grouped(),
        ]);
    }

    /**
     * Product columns plus the ids of the tags that were typed on the form.
     * Tags are resolved (and created when new) before the product transaction.
     *
     * @return array<string, mixed>
     */
    private function data(ProductRequest $request): array
    {
        $request->user()->store->ensureCanSell();

        return [
            ...$request->productData(),
            'tags' => $this->taxonomies->resolveTags($request->tagNames(), $request->user()),
        ];
    }

    /**
     * Active categories for the pickers, plus the product's current one even
     * if it has been deactivated since, so the form can show it.
     *
     * @return array<int, string>
     */
    private function categories(?int $include = null): array
    {
        return Category::query()
            ->active()
            ->when($include, fn ($query) => $query->orWhere('id', $include))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
