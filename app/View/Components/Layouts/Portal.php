<?php

namespace App\View\Components\Layouts;

use App\Enums\Portal as PortalEnum;
use App\Models\Store;
use App\Models\User;
use App\Support\PortalNavigation;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;

/**
 * The shell shared by every screen of both portals: sidebar, top bar, flash
 * messages and the page header.
 */
class Portal extends Component
{
    public PortalEnum $portal;

    public User $user;

    public ?Store $store;

    public string $appName;

    /** @var list<array<string, mixed>> */
    public array $navigation;

    public function __construct(
        Request $request,
        PortalNavigation $navigation,
        Settings $settings,
        public string $title,
        public ?string $subtitle = null,
        public ?string $back = null,
    ) {
        $this->portal = PortalEnum::fromRequest($request);
        $this->user = $request->user();
        $this->store = $this->portal === PortalEnum::Merchant ? $this->user->store : null;
        $this->appName = $settings->marketplaceName();
        $this->navigation = $navigation->for($this->portal, $this->user);
    }

    public function render(): View
    {
        return view('components.layouts.portal');
    }
}
