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

        $categoryIds = null;

        if (! empty($filters['category_id'])) {
            $id = (int) $filters['category_id'];
            $childIds = Category::query()->where('parent_id', $id)->pluck('id')->all();
            $categoryIds = [$id, ...$childIds];
        }

        $products = $request->user()->store->products()
            ->select([...Product::SUMMARY_COLUMNS, 'sku'])
            ->with(['category:id,parent_id,name', 'category.parent:id,name'])
            ->searchContains($filters['q'] ?? null, ['title', 'sku'])
            ->when($categoryIds, fn ($query, array $ids) => count($ids) === 1
                ? $query->where('category_id', $ids[0])
                : $query->whereIn('category_id', $ids))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->orderByDesc('id')
            ->simplePaginate(config('marketplace.pagination.web'))
            ->withQueryString();

        return view('merchant.products.index', [
            'products' => $products,
            'categories' => $this->flatCategories(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Product);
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

    public function edit(Request $request, Product $product): View
    {
        $this->authorize('manage', $product);

        return $this->form($request, $product->load(['images', 'tags:id,name']));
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

    private function form(Request $request, Product $product): View
    {
        $store = $request->user()->store->loadMissing('governorate:id,name_ar');

        return view('merchant.products.form', [
            'product' => $product,
            'store' => $store,
            'categoryGroups' => $this->groupedCategories($product->category_id),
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
     * Flat list of active categories with parent prefix for the filter dropdown.
     *
     * @return array<int, string>
     */
    private function flatCategories(): array
    {
        $roots = Category::query()
            ->active()
            ->roots()
            ->with(['activeChildren:id,parent_id,name'])
            ->orderBy('id')
            ->get(['id', 'parent_id', 'name']);

        $options = [];

        foreach ($roots as $root) {
            $options[$root->id] = $root->name;

            foreach ($root->activeChildren as $child) {
                $options[$child->id] = "{$root->name} › {$child->name}";
            }
        }

        return $options;
    }

    /**
     * Grouped categories for the product form picker (parent optgroups with
     * child options, plus the product's current category even if deactivated).
     *
     * @return list<array{label: string, options: array<int, string>}>
     */
    private function groupedCategories(?int $include = null): array
    {
        $roots = Category::query()
            ->active()
            ->roots()
            ->with(['activeChildren:id,parent_id,name'])
            ->orderBy('id')
            ->get(['id', 'parent_id', 'name']);

        $groups = [];
        $seen = [];

        foreach ($roots as $root) {
            $options = [];

            if ($root->activeChildren->isEmpty()) {
                $options[$root->id] = $root->name;
                $seen[$root->id] = true;
            } else {
                $options[$root->id] = "{$root->name} (عام)";
                $seen[$root->id] = true;

                foreach ($root->activeChildren as $child) {
                    $options[$child->id] = $child->name;
                    $seen[$child->id] = true;
                }
            }

            $groups[] = [
                'label' => $root->name,
                'options' => $options,
            ];
        }

        if ($include !== null && ! isset($seen[$include])) {
            $current = Category::query()->with('parent:id,name')->find($include);

            if ($current !== null) {
                $groups[] = [
                    'label' => 'التصنيف الحالي',
                    'options' => [$current->id => $current->fullLabel()],
                ];
            }
        }

        return $groups;
    }
}
