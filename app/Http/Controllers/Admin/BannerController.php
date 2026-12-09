<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromotionBanner;
use App\Services\PromotionBannerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Oversight of every store's banners (A-W11): take down one that violates
 * the rules, and lift the block after review.
 */
class BannerController extends Controller
{
    public function __construct(private readonly PromotionBannerService $banners) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'state' => ['nullable', 'in:active,blocked'],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return view('admin.banners.index', [
            'banners' => PromotionBanner::query()
                ->with(['store:id,name', 'product:id,title,deleted_at'])
                ->when(($filters['state'] ?? null) === 'active', fn ($query) => $query->where('is_active', true)->where('disabled_by_admin', false))
                ->when(($filters['state'] ?? null) === 'blocked', fn ($query) => $query->where('is_active', false)->where('disabled_by_admin', true))
                ->when($filters['store_id'] ?? null, fn ($query, $id) => $query->where('store_id', $id))
                ->orderByDesc('id')
                ->simplePaginate(12)
                ->withQueryString(),
        ]);
    }

    public function disable(Request $request, PromotionBanner $banner): RedirectResponse
    {
        $this->banners->disableByAdmin($banner, $request->user());

        return back()->with('success', 'تم تعطيل البانر، ولن يستطيع التاجر إعادة تفعيله قبل رفع الحظر.');
    }

    public function allow(Request $request, PromotionBanner $banner): RedirectResponse
    {
        $this->banners->allowByAdmin($banner, $request->user());

        return back()->with('success', 'تم رفع الحظر. يستطيع التاجر الآن إعادة تفعيل البانر.');
    }
}
