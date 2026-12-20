<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\TicketType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\SupportTicket;
use App\Services\AccountService;
use App\Services\SupportTicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Buyer web account hub, profile & password management, and support tickets.
 */
class BuyerAccountController extends Controller
{
    public function index(Request $request): View
    {
        $buyer = $request->user();

        return view('storefront.account.index', [
            'buyer' => $buyer,
            'ordersCount' => $buyer->storeOrders()->count(),
            'favoritesCount' => $buyer->favoriteProducts()->count(),
            'ticketsCount' => $buyer->supportTickets()->count(),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request, AccountService $accounts): RedirectResponse
    {
        $accounts->updateProfile($request->user(), $request->validated());

        return redirect()->route('storefront.account.index')->with('success', 'تم تحديث بيانات حسابك.');
    }

    public function updatePassword(UpdatePasswordRequest $request, AccountService $accounts): RedirectResponse
    {
        $accounts->changePassword($request->user(), $request->validated('password'), $request->session()->getId());

        return redirect()->route('storefront.account.index')->with('success', 'تم تغيير كلمة المرور بنجاح.');
    }

    public function tickets(Request $request): View
    {
        $buyer = $request->user();
        $tickets = $buyer->supportTickets()
            ->with('storeOrder:id')
            ->orderByDesc('updated_at')
            ->simplePaginate(15);

        $orders = $buyer->storeOrders()
            ->with('store:id,name')
            ->orderByDesc('id')
            ->limit(25)
            ->get(['id', 'store_id', 'created_at']);

        return view('storefront.account.tickets', [
            'tickets' => $tickets,
            'orders' => $orders,
        ]);
    }

    public function storeTicket(Request $request, SupportTicketService $service): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(TicketType::class)],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'body' => ['required', 'string', 'min:5', 'max:4000'],
            'store_order_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $ticket = $service->open(
            $request->user(),
            ['type' => $data['type'], 'subject' => $data['subject'], 'body' => $data['body']],
            isset($data['store_order_id']) ? (int) $data['store_order_id'] : null,
        );

        return redirect()->route('storefront.account.tickets.show', $ticket)->with('success', 'تم فتح التذكرة وإرسالها إلى إدارة المنصة.');
    }

    public function showTicket(SupportTicket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load(['storeOrder.store:id,name', 'messages.sender:id,name,role']);

        return view('storefront.account.ticket-show', [
            'ticket' => $ticket,
        ]);
    }

    public function replyTicket(Request $request, SupportTicket $ticket, SupportTicketService $service): RedirectResponse
    {
        $this->authorize('reply', $ticket);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:4000'],
        ]);

        $service->reply($ticket, $request->user(), $data['body']);

        return redirect()->route('storefront.account.tickets.show', $ticket)->with('success', 'تم إرسال ردّك.');
    }
}
