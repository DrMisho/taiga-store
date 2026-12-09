<?php

namespace Tests\Feature\Web;

use App\Enums\OrderStatus;
use App\Enums\TicketStatus;
use App\Models\StoreOrder;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAndSupportPortalTest extends TestCase
{
    use RefreshDatabase;

    /** CHECK-006 (merchant side), BOLA */
    public function test_a_merchant_sees_and_handles_only_the_orders_of_their_own_store(): void
    {
        $storeX = $this->merchantStore();
        $storeY = $this->merchantStore();
        $buyer = User::factory()->create(['name' => 'ليلى المشترية']);

        $group = $this->placeOrder($buyer, [$this->productIn($storeX)->id => 3, $this->productIn($storeY)->id => 2]);
        $orderX = $group->storeOrders->firstWhere('store_id', $storeX->id);
        $orderY = $group->storeOrders->firstWhere('store_id', $storeY->id);

        $this->actingAsMerchant($storeX);

        $this->get('/merchant/orders')->assertOk()->assertSee($orderX->code)->assertDontSee($orderY->code);
        $this->get('/merchant/orders?q='.$orderX->code)->assertOk()->assertSee($orderX->code);
        $this->get('/merchant/orders?q=ليلى')->assertOk()->assertSee($orderX->code);
        // Searching for another store's order number finds nothing.
        $this->get('/merchant/orders?q='.$orderY->code)->assertOk()->assertSee('لا توجد طلبات مطابقة.')->assertDontSee(route('merchant.orders.show', $orderY));
        $this->get('/merchant/orders?status=completed')->assertOk()->assertDontSee($orderX->code);
        $this->get('/merchant/orders?status=bogus')->assertSessionHasErrors('status');

        $this->get("/merchant/orders/{$orderX->id}")->assertOk()->assertSee('ليلى المشترية');
        $this->get("/merchant/orders/{$orderY->id}")->assertForbidden();
        $this->post("/merchant/orders/{$orderY->id}/transition", ['status' => 'confirmed'])->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $orderY->refresh()->status);
    }

    /** CHECK-007 */
    public function test_a_merchant_moves_an_order_along_the_allowed_path_only(): void
    {
        $store = $this->actingAsMerchant();
        $merchant = $store->owner()->firstOrFail();
        $order = $this->placeOrder($this->buyer(), [$this->productIn($store)->id => 1])->storeOrders->first();
        $transition = fn (string $status, array $extra = []) => $this->post("/merchant/orders/{$order->id}/transition", ['status' => $status, ...$extra]);

        // Skipping steps or inventing a status is refused.
        $transition('completed')->assertSessionHas('error');
        $transition('processing')->assertSessionHas('error');
        $transition('shipped')->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);

        $transition('confirmed', ['note' => 'تم التواصل مع المشتري'])->assertSessionHas('success');
        $transition('processing')->assertSessionHas('success');
        $transition('completed')->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertNotNull($order->confirmed_at);
        $this->assertNotNull($order->processing_at);
        $this->assertNotNull($order->completed_at);

        // A finished order is final.
        $transition('cancelled')->assertSessionHas('error');
        $transition('pending')->assertSessionHas('error');
        $this->assertSame(OrderStatus::Completed, $order->refresh()->status);

        $history = $order->histories()->orderBy('id')->get();
        $this->assertSame(['pending', 'confirmed', 'processing', 'completed'], $history->pluck('to_status')->map->value->all());
        $this->assertSame($merchant->id, $history->last()->actor_user_id);
        $this->assertSame('تم التواصل مع المشتري', $history[1]->note);

        $this->get("/merchant/orders/{$order->id}")->assertOk()->assertDontSee('تحديث الحالة');
    }

    public function test_a_merchant_can_cancel_before_processing_and_a_suspended_store_cannot_act(): void
    {
        $store = $this->actingAsMerchant();
        $product = $this->productIn($store);
        $cancellable = $this->placeOrder($this->buyer(), [$product->id => 1])->storeOrders->first();
        $frozen = $this->placeOrder($this->buyer(), [$product->id => 1])->storeOrders->first();

        $this->post("/merchant/orders/{$cancellable->id}/transition", ['status' => 'cancelled'])->assertSessionHas('success');
        $this->assertSame(OrderStatus::Cancelled, $cancellable->refresh()->status);
        $this->assertSame($store->owner_user_id, $cancellable->cancelled_by);

        $store->forceFill(['status' => 'suspended'])->save();
        $this->actingAsMerchant($store);

        $this->get("/merchant/orders/{$frozen->id}")->assertOk()->assertDontSee('تحديث الحالة');
        $this->post("/merchant/orders/{$frozen->id}/transition", ['status' => 'confirmed'])->assertSessionHas('error');
        $this->assertSame(OrderStatus::Pending, $frozen->refresh()->status);
    }

    public function test_an_expired_store_can_still_finish_the_orders_it_already_has(): void
    {
        $store = $this->merchantStore();
        $order = $this->placeOrder($this->buyer(), [$this->productIn($store)->id => 1])->storeOrders->first();

        $store->forceFill(['subscription_ends_at' => now()->subHour()])->save();
        $this->actingAsMerchant($store);

        $this->post("/merchant/orders/{$order->id}/transition", ['status' => 'confirmed'])->assertSessionHas('success');
        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);
    }

    /** ADMIN-002 */
    public function test_an_administrator_sees_every_order_and_must_justify_an_intervention(): void
    {
        $storeX = $this->merchantStore();
        $storeY = $this->merchantStore();
        $buyer = $this->buyer();
        $group = $this->placeOrder($buyer, [$this->productIn($storeX)->id => 1, $this->productIn($storeY)->id => 1]);
        [$orderX, $orderY] = [$group->storeOrders->firstWhere('store_id', $storeX->id), $group->storeOrders->firstWhere('store_id', $storeY->id)];
        $admin = $this->actingAsAdmin();

        $this->get('/admin/orders')->assertOk()->assertSee($orderX->code)->assertSee($orderY->code)->assertSee($storeX->name);
        $this->get("/admin/orders?store_id={$storeX->id}")->assertOk()->assertSee($orderX->code)->assertDontSee($orderY->code);
        $this->get("/admin/orders?buyer_id={$buyer->id}&status=pending")->assertOk()->assertSee($orderY->code);
        $this->get('/admin/orders?q='.mb_substr($buyer->email, 0, 6))->assertOk()->assertSee($orderX->code);
        $this->get("/admin/orders/{$orderX->id}")->assertOk()->assertSee('سبب التدخل');

        $this->post("/admin/orders/{$orderX->id}/transition", ['status' => 'cancelled'])->assertSessionHasErrors('note');
        $this->assertSame(OrderStatus::Pending, $orderX->refresh()->status);

        // Even an administrator cannot leave the state machine.
        $this->post("/admin/orders/{$orderX->id}/transition", ['status' => 'completed', 'note' => 'محاولة تجاوز'])->assertSessionHas('error');

        $this->post("/admin/orders/{$orderX->id}/transition", ['status' => 'cancelled', 'note' => 'بطلب من المشتري عبر الدعم'])->assertSessionHas('success');

        $this->assertSame(OrderStatus::Cancelled, $orderX->refresh()->status);
        $this->assertSame(OrderStatus::Pending, $orderY->refresh()->status, 'The sibling order of the same checkout is untouched.');
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'order.status_overridden', 'actor_user_id' => $admin->id, 'entity_id' => $orderX->id]);
        $this->assertSame('بطلب من المشتري عبر الدعم', $orderX->histories()->get()->last()->note);
    }

    /** SUP-003 */
    public function test_a_merchant_opens_a_ticket_and_the_administration_answers_and_closes_it(): void
    {
        $store = $this->actingAsMerchant();
        $order = $this->placeOrder($this->buyer(), [$this->productIn($store)->id => 1])->storeOrders->first();
        $foreignOrder = $this->placeOrder($this->buyer(), [$this->productIn($this->merchantStore())->id => 1])->storeOrders->first();
        $form = ['type' => 'inquiry', 'subject' => 'استفسار عن طلب', 'body' => 'المشتري لا يرد على الهاتف، ما الإجراء؟'];

        $this->get('/merchant/tickets/create')->assertOk();

        // A ticket may reference the merchant's own orders only.
        $this->post('/merchant/tickets', [...$form, 'order_code' => $foreignOrder->code])->assertSessionHas('error');
        $this->post('/merchant/tickets', [...$form, 'order_code' => 'not-a-code'])->assertSessionHasErrors('store_order_id');
        $this->assertSame(0, SupportTicket::query()->count());

        $this->post('/merchant/tickets', [...$form, 'order_code' => $order->code, 'user_id' => 1, 'status' => 'closed'])->assertSessionHas('success');

        $ticket = SupportTicket::query()->sole();
        $this->assertSame($store->owner_user_id, $ticket->user_id);
        $this->assertSame($order->id, $ticket->store_order_id);
        $this->assertSame(TicketStatus::Open, $ticket->status);

        $this->get('/merchant/tickets')->assertOk()->assertSee('استفسار عن طلب');
        $this->get("/merchant/tickets/{$ticket->id}")->assertOk()->assertSee($order->code);
        // Closing is an administrator's action; the merchant has no such route.
        $this->put("/admin/tickets/{$ticket->id}/status", ['status' => 'closed'])->assertForbidden();

        // Another merchant cannot read or answer it.
        $this->actingAsMerchant();
        $this->get('/merchant/tickets')->assertOk()->assertDontSee('استفسار عن طلب');
        $this->get("/merchant/tickets/{$ticket->id}")->assertForbidden();
        $this->post("/merchant/tickets/{$ticket->id}/messages", ['body' => 'تطفّل'])->assertForbidden();

        $admin = $this->actingAsAdmin();
        $this->get('/admin/tickets?role=merchant&status=open')->assertOk()->assertSee('استفسار عن طلب');
        $this->get('/admin/tickets?role=buyer')->assertOk()->assertDontSee('استفسار عن طلب');
        $this->get("/admin/tickets/{$ticket->id}")->assertOk()->assertSee('المشتري لا يرد على الهاتف');
        $this->post("/admin/tickets/{$ticket->id}/messages", ['body' => 'يمكنك إلغاء الطلب بعد محاولتين.'])->assertSessionHas('success');
        $this->put("/admin/tickets/{$ticket->id}/status", ['status' => 'closed'])->assertSessionHas('success');
        $this->put("/admin/tickets/{$ticket->id}/status", ['status' => 'archived'])->assertSessionHasErrors('status');

        $this->assertSame(TicketStatus::Closed, $ticket->refresh()->status);
        $this->assertSame($admin->id, $ticket->messages()->sole()->sender_user_id);

        // A closed ticket takes no more replies until it is reopened.
        $this->actingAsMerchant($store);
        $this->get("/merchant/tickets/{$ticket->id}")->assertOk()->assertSee('يمكنك إلغاء الطلب بعد محاولتين.')->assertSee('هذه التذكرة مغلقة');
        $this->post("/merchant/tickets/{$ticket->id}/messages", ['body' => 'شكرًا'])->assertSessionHas('error');
        $this->assertSame(1, $ticket->messages()->count());
    }

    public function test_an_applicant_without_a_store_can_still_reach_support(): void
    {
        $merchant = User::factory()->merchant()->create();
        $this->actingAs($merchant);

        $this->get('/merchant/tickets')->assertOk();
        $this->post('/merchant/tickets', ['type' => 'inquiry', 'subject' => 'متى يُراجع طلبي؟', 'body' => 'قدّمت طلب فتح متجر منذ أسبوع.'])
            ->assertSessionHas('success');

        $ticket = SupportTicket::query()->sole();
        $this->get("/merchant/tickets/{$ticket->id}")->assertOk()->assertSee('متى يُراجع طلبي؟');
        $this->assertSame(0, StoreOrder::query()->count());
    }
}
