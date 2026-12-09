<?php

namespace App\Http\Requests;

use App\Enums\TicketType;
use App\Models\StoreOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * New ticket from a buyer (API) or a merchant (portal). Whether the linked
 * order really belongs to the author is checked by SupportTicketService.
 */
class SupportTicketRequest extends FormRequest
{
    /**
     * The portal form asks for the order's display code (SO-000201); the API
     * sends the numeric id. Both end up as `store_order_id`.
     */
    protected function prepareForValidation(): void
    {
        if (filled($this->input('order_code'))) {
            $this->merge(['store_order_id' => StoreOrder::idFromCode($this->input('order_code')) ?? 0]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TicketType::class)],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'body' => ['required', 'string', 'min:5', 'max:5000'],
            'store_order_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{type: string, subject: string, body: string}
     */
    public function ticketData(): array
    {
        return $this->safe()->only(['type', 'subject', 'body']);
    }

    public function storeOrderId(): ?int
    {
        $id = $this->validated('store_order_id');

        return $id === null ? null : (int) $id;
    }
}
