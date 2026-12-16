<?php

namespace Tests\Feature\Api;

use App\Models\SupportTicket;
use App\Services\SupportTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportAndErrorsApiTest extends TestCase
{
    use RefreshDatabase;

    /** SUP-001 */
    public function test_buyer_opens_a_complaint_linked_to_their_own_order_and_follows_the_replies(): void
    {
        $buyer = $this->actingAsBuyer();
        $order = $this->placeOrder($buyer, [$this->productIn($this->merchantStore())->id => 1])->storeOrders->first();

        $ticketId = $this->postJson('/api/v1/support-tickets', [
            'type' => 'complaint', 'subject' => 'تأخر الطلب', 'body' => 'لم يتواصل معي المتجر حتى الآن.', 'store_order_id' => $order->id,
        ])->assertCreated()->assertJsonPath('data.status', 'open')->assertJsonPath('data.store_order_id', $order->id)->json('data.id');

        $ticket = SupportTicket::query()->findOrFail($ticketId);
        $this->assertSame($buyer->id, $ticket->user_id);

        app(SupportTicketService::class)->reply($ticket, $this->admin(), 'نتابع الأمر مع المتجر.');
        $this->postJson("/api/v1/support-tickets/{$ticketId}/messages", ['body' => 'شكرًا لكم.'])->assertCreated();

        $this->getJson("/api/v1/support-tickets/{$ticketId}")
            ->assertOk()
            ->assertJsonCount(2, 'data.messages')
            ->assertJsonPath('data.messages.0.from_support', true)
            ->assertJsonPath('data.messages.1.from_support', false);

        $this->getJson('/api/v1/support-tickets')->assertOk()->assertJsonCount(1, 'data');
    }

    /** SUP-002 */
    public function test_buyer_cannot_link_someone_elses_order_or_read_someone_elses_ticket(): void
    {
        $foreignOrder = $this->placeOrder($this->buyer(), [$this->productIn($this->merchantStore())->id => 1])->storeOrders->first();
        $foreignTicket = SupportTicket::factory()->create();

        $this->actingAsBuyer();

        $this->postJson('/api/v1/support-tickets', [
            'type' => 'complaint', 'subject' => 'طلب ليس لي', 'body' => 'محاولة ربط طلب مشترٍ آخر.', 'store_order_id' => $foreignOrder->id,
        ])->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');

        $this->getJson("/api/v1/support-tickets/{$foreignTicket->id}")->assertForbidden();
        $this->postJson("/api/v1/support-tickets/{$foreignTicket->id}/messages", ['body' => 'تطفل'])->assertForbidden();
        $this->getJson('/api/v1/support-tickets')->assertJsonCount(0, 'data');

        $this->assertDatabaseCount('support_tickets', 1);
        $this->assertDatabaseCount('support_messages', 0);
    }

    public function test_a_closed_ticket_does_not_accept_new_messages(): void
    {
        $buyer = $this->actingAsBuyer();
        $ticket = SupportTicket::factory()->closed()->for($buyer)->create();

        $this->postJson("/api/v1/support-tickets/{$ticket->id}/messages", ['body' => 'هل من جديد؟'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'TICKET_CLOSED');
    }

    /** API-002 */
    public function test_every_error_uses_the_same_envelope(): void
    {
        $responses = [
            401 => $this->getJson('/api/v1/me'),
            404 => $this->getJson('/api/v1/products/999999'),
            405 => $this->deleteJson('/api/v1/products'),
            422 => $this->postJson('/api/v1/auth/login', []),
        ];

        $this->actingAsBuyer();
        $responses[403] = $this->getJson('/api/v1/store-orders/'.$this->placeOrder($this->buyer(), [$this->productIn($this->merchantStore())->id => 1])->storeOrders->first()->id);
        $responses[409] = $this->postCheckout([$this->productIn($this->merchantStore('suspended'))->id => 1]);

        foreach ($responses as $status => $response) {
            $response->assertStatus($status)->assertJsonStructure(['message', 'code', 'errors']);
            $this->assertSame(['message', 'code', 'errors'], array_keys($response->json()));
            $this->assertMatchesRegularExpression('/^[A-Z_]+$/', $response->json('code'));
        }

        // Unknown API paths answer in JSON too, even without an Accept header.
        $this->get('/api/v1/nope')->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
    }

    public function test_api_responses_carry_security_headers(): void
    {
        $this->getJson('/api/v1/governorates')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
    }
}
