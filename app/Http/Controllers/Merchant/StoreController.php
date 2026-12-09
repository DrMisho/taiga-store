<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\StoreProfileRequest;
use App\Models\Governorate;
use App\Services\StoreService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "My store" (M-W04). The store is always the signed-in merchant's own: it
 * is never looked up from an id in the URL or the form.
 */
class StoreController extends Controller
{
    public function edit(Request $request): View
    {
        return view('merchant.store.edit', [
            'store' => $request->user()->store,
            'governorates' => Governorate::query()->active()->orderBy('name_ar')->pluck('name_ar', 'id'),
        ]);
    }

    public function update(StoreProfileRequest $request, StoreService $stores): RedirectResponse
    {
        $stores->updateProfile($request->user()->store, $request->profile(), $request->file('logo'));

        return back()->with('success', 'تم حفظ بيانات المتجر.');
    }
}
