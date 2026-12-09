<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessException;
use App\Models\StoreOrder;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Support tickets between a buyer or merchant and the administration
 * (BR-060). There is no buyer-to-merchant messaging (BR-061).
 */
class SupportTicketService
{
    /**
     * @param  array{type: string, subject: string, body: string}  $data
     */
    public function open(User $owner, array $data, ?int $storeOrderId = null): SupportTicket
    {
        $ticket = new SupportTicket($data);
        $ticket->user_id = $owner->getKey();
        $ticket->store_order_id = $storeOrderId === null ? null : $this->ownedOrderId($owner, $storeOrderId);
        $ticket->status = TicketStatus::Open;
        $ticket->save();

        return $ticket;
    }

    public function reply(SupportTicket $ticket, User $sender, string $body): SupportMessage
    {
        return DB::transaction(function () use ($ticket, $sender, $body): SupportMessage {
            $ticket = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->getKey());

            if (! $ticket->isOpen()) {
                throw BusinessException::conflict('التذكرة مغلقة ولا يمكن إضافة رسائل إليها.', 'TICKET_CLOSED');
            }

            $message = new SupportMessage;
            $message->support_ticket_id = $ticket->getKey();
            $message->sender_user_id = $sender->getKey();
            $message->body = $body;
            $message->save();

            $ticket->touch();

            return $message;
        });
    }

    public function setStatus(SupportTicket $ticket, TicketStatus $status): void
    {
        $ticket->status = $status;
        $ticket->save();
    }

    /**
     * A ticket may only reference an order its author is a party to: the
     * buyer who placed it or the merchant whose store received it.
     */
    private function ownedOrderId(User $owner, int $storeOrderId): int
    {
        $order = StoreOrder::query()->find($storeOrderId);

        $isParty = $order !== null && match ($owner->role) {
            UserRole::Buyer => $order->buyer_id === $owner->getKey(),
            UserRole::Merchant => $order->store_id === $owner->store?->getKey(),
            UserRole::SuperAdmin => false,
        };

        if (! $isParty) {
            throw BusinessException::forbidden('لا يمكنك ربط هذا الطلب بالتذكرة.');
        }

        return $order->getKey();
    }
}
