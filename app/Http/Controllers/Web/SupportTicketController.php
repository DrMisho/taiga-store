<?php

namespace App\Http\Controllers\Web;

use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupportMessageRequest;
use App\Http\Requests\SupportTicketRequest;
use App\Models\SupportTicket;
use App\Services\SupportTicketService;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Support tickets in both portals: a merchant sees and opens their own
 * (M-W13); an administrator sees everyone's, replies and closes (A-W12).
 */
class SupportTicketController extends Controller
{
    public function __construct(private readonly SupportTicketService $tickets) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'type' => ['nullable', Rule::enum(TicketType::class)],
            'role' => ['nullable', Rule::in([UserRole::Buyer->value, UserRole::Merchant->value])],
        ]);

        $user = $request->user();

        $tickets = ($user->isAdmin() ? SupportTicket::query()->with('user:id,name,role') : $user->supportTickets())
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($user->isAdmin() && ($filters['role'] ?? null), fn ($query) => $query->whereHas(
                'user', fn ($author) => $author->where('role', $filters['role']),
            ))
            ->orderByDesc('id')
            ->simplePaginate(config('marketplace.pagination.web'))
            ->withQueryString();

        return view('shared.tickets.index', ['tickets' => $tickets]);
    }

    public function create(Settings $settings): View
    {
        return view('shared.tickets.create', ['supportPhone' => $settings->supportPhone()]);
    }

    public function store(SupportTicketRequest $request): RedirectResponse
    {
        $ticket = $this->tickets->open($request->user(), $request->ticketData(), $request->storeOrderId());

        return redirect()->route('merchant.tickets.show', $ticket)->with('success', 'تم إرسال التذكرة إلى الإدارة.');
    }

    public function show(SupportTicket $ticket): View
    {
        $this->authorize('view', $ticket);

        return view('shared.tickets.show', [
            'ticket' => $ticket->load(['user:id,name,email,phone,role', 'messages.sender:id,name,role', 'storeOrder:id,store_id']),
        ]);
    }

    public function reply(SupportMessageRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorize('reply', $ticket);

        $this->tickets->reply($ticket, $request->user(), $request->validated('body'));

        return back()->with('success', 'تم إرسال الرد.');
    }

    /**
     * Administrator only (the route exists only under /admin).
     */
    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', Rule::enum(TicketStatus::class)]])['status'];

        $this->tickets->setStatus($ticket, TicketStatus::from($status));

        return back()->with('success', 'تم تحديث حالة التذكرة.');
    }
}
