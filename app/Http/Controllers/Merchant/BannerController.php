<?php

namespace App\Http\Controllers\Merchant;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\BannerRequest;
use App\Models\Product;
use App\Models\PromotionBanner;
use App\Services\PromotionBannerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Promotion banners of the merchant's own store (M-W11, BR-050).
 */
class BannerController extends Controller
{
    /** Products offered in the picker; the newest ones are the likeliest to be promoted. */
    private const PICKER_LIMIT = 300;

    public function __construct(private readonly PromotionBannerService $banners) {}

    public function index(Request $request): View
    {
        $store = $request->user()->store;

        return view('merchant.banners.index', [
            'banners' => $store->banners()->with('product:id,title,status,deleted_at')->orderByDesc('id')->paginate(12),
            'activeCount' => $store->banners()->where('is_active', true)->count(),
            'limit' => config('marketplace.limits.active_banners_per_store'),
            'products' => $store->products()
                ->where('status', ProductStatus::Active)
                ->orderByDesc('id')
                ->limit(self::PICKER_LIMIT)
                ->pluck('title', 'id'),
        ]);
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        // Any product id may be submitted; the service refuses one that is not
        // this store's (docs/11-TEST-PLAN.md, BAN-002).
        $product = Product::query()->findOrFail($request->integer('product_id'));

        $this->banners->create($request->user()->store, $product, $request->file('image'), $request->boolean('is_active'));

        return back()->with('success', 'تمت إضافة البانر.');
    }

    /**
     * Switch the banner on or off.
     */
    public function update(PromotionBanner $banner): RedirectResponse
    {
        $this->authorize('manage', $banner);

        $this->banners->setActive($banner, ! $banner->is_active);

        return back()->with('success', 'تم تحديث حالة البانر.');
    }

    public function destroy(PromotionBanner $banner): RedirectResponse
    {
        $this->authorize('manage', $banner);

        $this->banners->delete($banner);

        return back()->with('success', 'تم حذف البانر.');
    }
}
