<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;
use App\Support\AuditLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Platform settings (A-W13): the support phone is editable; the marketplace
 * name and the currency are shown read-only.
 */
class SettingController extends Controller
{
    public function edit(Settings $settings): View
    {
        return view('admin.settings.edit', [
            'supportPhone' => $settings->supportPhone(),
            'marketplaceName' => $settings->marketplaceName(),
            'currency' => $settings->currency(),
            'usdToSypRate' => $settings->usdToSypRate(),
        ]);
    }

    public function update(SettingRequest $request, Settings $settings, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $settings, $audit): void {
            $previous = $settings->supportPhone();
            $settings->set(Settings::SUPPORT_PHONE, $request->validated('platform_support_phone'));

            $audit->record(
                $request->user(),
                'setting.updated',
                Setting::query()->where('key', Settings::SUPPORT_PHONE)->firstOrFail(),
                ['key' => Settings::SUPPORT_PHONE, 'from' => $previous, 'to' => $request->validated('platform_support_phone')],
            );
        });

        return back()->with('success', 'تم حفظ رقم الدعم.');
    }
}
