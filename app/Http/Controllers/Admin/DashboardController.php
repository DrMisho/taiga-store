<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\StoreApplication;
use App\Models\SubscriptionRequest;
use App\Services\DashboardService;
use App\Services\SubscriptionService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * A-W02: platform KPIs plus the two queues that need an administrator.
     */
    public function __invoke(DashboardService $dashboard): View
    {
        return view('admin.dashboard', [
            'stats' => $dashboard->admin(),
            'pendingApplications' => StoreApplication::query()
                ->where('status', ApplicationStatus::PendingReview)
                ->with('merchant:id,name')
                ->orderBy('id')
                ->limit(5)
                ->get(),
            'awaitingCash' => SubscriptionService::isEnabled()
                ? SubscriptionRequest::query()
                    ->awaitingCash()
                    ->with(['store:id,name', 'application:id,name'])
                    ->orderBy('id')
                    ->limit(5)
                    ->get()
                : collect(),
        ]);
    }
}
