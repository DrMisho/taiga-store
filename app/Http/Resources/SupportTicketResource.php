<?php

namespace App\Http\Resources;

use App\Models\SupportMessage;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SupportTicket
 */
class SupportTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'subject' => $this->subject,
            'body' => $this->body,
            'status' => $this->status,
            'status_label' => $this->status->label(),
            'store_order_id' => $this->store_order_id,
            'messages' => $this->whenLoaded('messages', fn () => $this->messages->map(fn (SupportMessage $message): array => [
                'id' => $message->id,
                'body' => $message->body,
                // The reader only needs to know which side wrote it, not who.
                'from_support' => $message->sender_user_id !== $this->user_id,
                'created_at' => $message->created_at,
            ])),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
