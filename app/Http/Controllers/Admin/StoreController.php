<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReasonRequest;
use App\Models\Governorate;
use App\Models\Store;
use App\Services\StoreService;
use App\Services\SubscriptionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Stores and their merchants (A-W04).
 */
class StoreController extends Controller
{
    public function __construct(private readonly StoreService $stores) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(StoreStatus::class)],
            'governorate_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return view('admin.stores.index', [
            'stores' => Store::query()
                ->with(['owner:id,name,phone', 'governorate'])
                ->searchPrefix($filters['q'] ?? null, ['name'])
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->when($filters['governorate_id'] ?? null, fn ($query, $id) => $query->where('governorate_id', $id))
                ->orderByDesc('id')
                ->simplePaginate(config('marketplace.pagination.web'))
                ->withQueryString(),
            'governorates' => Governorate::query()->orderBy('name_ar')->pluck('name_ar', 'id'),
        ]);
    }

    public function show(Store $store): View
    {
        return view('admin.stores.show', [
            'store' => $store->load(['owner', 'governorate']),
            'activeProducts' => $store->products()->where('status', ProductStatus::Active)->count(),
            'ordersCount' => $store->orders()->count(),
            'periods' => SubscriptionService::isEnabled()
                ? $store->subscriptions()->with('request:id,type,confirmed_amount,currency')->orderByDesc('id')->limit(12)->get()
                : collect(),
        ]);
    }

    public function suspend(ReasonRequest $request, Store $store): RedirectResponse
    {
        $this->stores->suspend($store, $request->user(), $request->reason());

        return back()->with('success', 'تم تعليق المتجر وإخفاؤه عن المشترين.');
    }

    public function reactivate(Request $request, Store $store): RedirectResponse
    {
        $this->stores->reactivate($store, $request->user());

        return back()->with('success', 'تمت إعادة تفعيل المتجر.');
    }
}
