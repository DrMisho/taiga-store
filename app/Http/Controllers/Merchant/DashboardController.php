<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * M-W03. Order figures are order values, not collected money: payment
     * happens outside the platform (docs/15-UI-UX.md, "Dashboard integrity").
     */
    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        $store = $request->user()->store;

        return view('merchant.dashboard', [
            'store' => $store,
            'stats' => $dashboard->merchant($store),
            'recentOrders' => $store->orders()->orderByDesc('id')->limit(6)->get(),
        ]);
    }
}
