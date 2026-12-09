<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PaginationRequest;
use App\Http\Requests\SupportMessageRequest;
use App\Http\Requests\SupportTicketRequest;
use App\Http\Resources\SupportTicketResource;
use App\Models\SupportTicket;
use App\Services\SupportTicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SupportTicketController extends Controller
{
    public function __construct(private readonly SupportTicketService $tickets) {}

    public function index(PaginationRequest $request): AnonymousResourceCollection
    {
        return SupportTicketResource::collection(
            $request->user()->supportTickets()->orderByDesc('id')->simplePaginate($request->perPage()),
        );
    }

    public function store(SupportTicketRequest $request): JsonResponse
    {
        $ticket = $this->tickets->open($request->user(), $request->ticketData(), $request->storeOrderId());

        return SupportTicketResource::make($ticket->load('messages'))->response()->setStatusCode(201);
    }

    public function show(SupportTicket $supportTicket): SupportTicketResource
    {
        $this->authorize('view', $supportTicket);

        return SupportTicketResource::make($supportTicket->load('messages'));
    }

    public function reply(SupportMessageRequest $request, SupportTicket $supportTicket): JsonResponse
    {
        $this->authorize('reply', $supportTicket);

        $this->tickets->reply($supportTicket, $request->user(), $request->validated('body'));

        return SupportTicketResource::make($supportTicket->refresh()->load('messages'))->response()->setStatusCode(201);
    }
}
