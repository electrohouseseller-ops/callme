<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderIntakeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ConfirmationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $owner;

    private User $agent;

    private User $agent2;

    private User $packer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('assignment_mode', 'manual');
        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->agent = User::factory()->create(['role' => 'agent', 'name' => 'Agent A']);
        $this->agent2 = User::factory()->create(['role' => 'agent', 'name' => 'Agent B']);
        $this->packer = User::factory()->create(['role' => 'packer']);
        $this->product = Product::create(['internal_name' => 'Gel', 'display_name' => 'جل', 'sku' => 'GEL', 'color' => '#00ff00', 'unit_cost' => 37.5]);
        $this->product->offers()->createMany([
            ['qty_paid' => 1, 'qty_free' => 0, 'price' => 149],
            ['qty_paid' => 2, 'qty_free' => 1, 'price' => 249],
        ]);
        $this->product->upsells()->create(['name' => 'كريم X', 'price' => 50]);
    }

    private function order(array $data = []): Order
    {
        return app(OrderIntakeService::class)->create(array_merge([
            'customer_name' => 'Sara', 'phone' => '0661'.random_int(100000, 999999), 'city' => 'Rabat',
            'items' => [['sku' => 'GEL', 'quantity' => 1]], 'utm_source' => 'facebook',
        ], $data), Store::firstOrCreate(['name' => 'S']), ['via' => 'api']);
    }

    public function test_roles_are_enforced(): void
    {
        $this->actingAs($this->agent)->get('/admin/orders')->assertForbidden();
        $this->actingAs($this->agent)->get('/admin/settings')->assertForbidden();
        $this->actingAs($this->agent)->get('/admin/products')->assertForbidden();
        $this->actingAs($this->packer)->get('/queue')->assertForbidden();
        $this->actingAs($this->packer)->get('/packing')->assertOk();
        $this->actingAs($this->owner)->get('/admin/settings')->assertOk();
        $this->get('/queue')->assertOk();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/queue')->assertRedirect('/login');
    }

    public function test_login_and_disabled_users(): void
    {
        $this->post('/login', ['email' => $this->agent->email, 'password' => 'password'])->assertRedirect('/');
        $this->post('/logout');
        $this->agent->update(['is_active' => false]);
        $this->post('/login', ['email' => $this->agent->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_agent_never_sees_costs(): void
    {
        $order = $this->order();
        $html = $this->actingAs($this->agent)->get("/orders/{$order->id}")->assertOk()->getContent();
        $this->assertStringNotContainsString('37.5', $html);
        $this->assertStringNotContainsString('unit_cost', $html);
        $json = $this->actingAs($this->agent)->getJson('/queue/feed')->assertOk()->getContent();
        $this->assertStringNotContainsString('37.5', $json);
    }

    public function test_no_answer_steps_up_to_final(): void
    {
        $order = $this->order();
        foreach (['no_answer_1', 'no_answer_2', 'no_answer_final'] as $expected) {
            $this->actingAs($this->agent)->post("/orders/{$order->id}/action", ['action' => 'no_answer'])->assertRedirect();
            $this->assertSame($expected, $order->fresh()->status);
        }
        $this->assertSame(3, $order->fresh()->attempts);
        $this->assertSame(0, Order::inQueue()->count());
    }

    public function test_max_attempts_is_configurable(): void
    {
        Setting::set('max_attempts', 1);
        $order = $this->order();
        $this->actingAs($this->agent)->post("/orders/{$order->id}/action", ['action' => 'no_answer']);
        $this->assertSame('no_answer_final', $order->fresh()->status);
    }

    public function test_call_back_later_returns_to_queue_at_the_time(): void
    {
        $order = $this->order();
        $this->actingAs($this->agent)->post("/orders/{$order->id}/action", ['action' => 'call_back_later'])->assertSessionHasErrors('callback_at');
        $this->actingAs($this->agent)->post("/orders/{$order->id}/action", ['action' => 'call_back_later', 'callback_at' => now()->addHour()->format('Y-m-d H:i')]);
        $this->assertSame('call_back_later', $order->fresh()->status);
        $this->assertSame(0, Order::inQueue()->count());
        $this->travel(61)->minutes();
        $this->assertSame(1, Order::inQueue()->count());
    }

    public function test_confirm_and_cancel(): void
    {
        $a = $this->order();
        $this->actingAs($this->agent)->post("/orders/{$a->id}/action", ['action' => 'confirmed']);
        $a->refresh();
        $this->assertSame('confirmed', $a->status);
        $this->assertSame($this->agent->id, $a->confirmed_by);
        $this->assertSame($this->agent->id, $a->assigned_to);

        $b = $this->order();
        $this->actingAs($this->agent)->post("/orders/{$b->id}/action", ['action' => 'cancelled'])->assertSessionHasErrors('cancel_reason');
        $this->actingAs($this->agent)->post("/orders/{$b->id}/action", ['action' => 'cancelled', 'cancel_reason' => 'price']);
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->assertSame('price', $b->fresh()->cancel_reason);
        $this->assertSame(3, $b->history()->count() + $a->history()->count() - 1);
    }

    public function test_lock_blocks_other_agents(): void
    {
        $order = $this->order();
        $this->actingAs($this->agent)->get("/orders/{$order->id}")->assertOk();
        $this->assertSame($this->agent->id, $order->fresh()->locked_by);
        $this->assertSame($this->agent->id, $order->fresh()->assigned_to);
        // Agent B: order now belongs to agent A
        $this->actingAs($this->agent2)->post("/orders/{$order->id}/action", ['action' => 'confirmed'])->assertForbidden();
        // A manager can look, but cannot act while it is locked
        $this->actingAs($this->owner)->get("/orders/{$order->id}")->assertOk()->assertSee('Agent A');
        $this->actingAs($this->owner)->post("/orders/{$order->id}/action", ['action' => 'confirmed'])->assertSessionHasErrors('order');
        // After the lock expires, the manager can act
        $this->travel(11)->minutes();
        $this->actingAs($this->owner)->post("/orders/{$order->id}/action", ['action' => 'confirmed'])->assertSessionHasNoErrors();
    }

    public function test_agent_cannot_open_order_of_another_agent_or_fake(): void
    {
        $order = $this->order();
        $order->update(['assigned_to' => $this->agent2->id]);
        $this->actingAs($this->agent)->get("/orders/{$order->id}")->assertForbidden();
        $fake = $this->order(['phone' => '123']);
        $this->actingAs($this->agent)->get("/orders/{$fake->id}")->assertForbidden();
    }

    public function test_edit_offer_and_addon_recalculates_total(): void
    {
        $order = $this->order();
        $item = $order->items->first();
        $offer = $this->product->offers()->where('qty_paid', 2)->first();
        $upsell = $this->product->upsells()->first();
        $this->actingAs($this->agent)->put("/orders/{$order->id}/details", [
            'customer_name' => 'Sara B', 'phone' => '0661000000', 'city' => 'Fes', 'address' => 'x',
            'note' => $order->note, 'items' => [$item->id => ['offer_id' => $offer->id]], 'upsell_ids' => [$upsell->id],
        ])->assertRedirect();
        $order->refresh();
        $this->assertEquals(299, $order->total_price);
        $this->assertSame('+212661000000', $order->phone);
        $this->assertSame('2 + 1 جل – 299 درهم + كريم X', $order->note);
        $this->assertTrue(ActivityLog::where('action', 'order.details')->exists());

        $this->actingAs($this->agent)->put("/orders/{$order->id}/details", [
            'customer_name' => 'Sara B', 'phone' => 'bad', 'note' => '',
        ])->assertSessionHasErrors('phone');
    }

    public function test_whatsapp_link_uses_product_template(): void
    {
        $order = $this->order();
        \App\Models\WhatsappTemplate::create(['product_id' => $this->product->id, 'body' => 'Hi {customer_name}, {offer} {product_display_name} = {total} to {city}']);
        $response = $this->actingAs($this->agent)->get("/orders/{$order->id}/whatsapp");
        $location = urldecode($response->headers->get('Location'));
        $this->assertStringStartsWith('https://wa.me/212661', $location);
        $this->assertStringContainsString('Hi Sara, 1 جل = 149 MAD', str_replace('درهم', 'MAD', $location));
        $this->assertStringContainsString('to Rabat', $location);
    }

    public function test_round_robin_assignment_between_online_agents(): void
    {
        Setting::set('assignment_mode', 'round_robin');
        User::query()->where('role', 'agent')->update(['last_seen_at' => now()]);
        $a = $this->order();
        $b = $this->order();
        $c = $this->order();
        $this->assertNotNull($a->fresh()->assigned_to);
        $this->assertNotSame($a->fresh()->assigned_to, $b->fresh()->assigned_to);
        $this->assertSame($a->fresh()->assigned_to, $c->fresh()->assigned_to);
        // Each agent's queue shows their own orders (plus unassigned ones)
        $mine = $this->actingAs($this->agent)->getJson('/queue/feed')->json('count');
        $this->assertGreaterThanOrEqual(1, $mine);
        $this->assertLessThan(3, $mine);
    }

    public function test_admin_can_restore_fake_order_to_queue(): void
    {
        $fake = $this->order(['utm_source' => null]);
        $this->assertTrue($fake->is_fake);
        $this->actingAs($this->owner)->post("/admin/orders/{$fake->id}/restore")->assertRedirect();
        $this->assertFalse($fake->fresh()->is_fake);
        $this->assertSame(1, Order::inQueue()->count());
        $this->actingAs($this->agent)->post("/admin/orders/{$fake->id}/restore")->assertForbidden();
    }

    public function test_manual_order_is_not_filtered_for_missing_tracking(): void
    {
        $this->actingAs($this->owner)->post('/admin/orders', [
            'customer_name' => 'Ali', 'phone' => '0677112233', 'city' => 'Agadir', 'product_id' => $this->product->id,
            'offer_id' => $this->product->offers()->where('qty_paid', 2)->value('id'),
            'upsell_ids' => [$this->product->upsells()->value('id')],
        ])->assertRedirect('/admin/orders');
        $order = Order::first();
        $this->assertFalse($order->is_fake);
        $this->assertEquals(299, $order->total_price);
        $this->assertSame('manual', $order->created_via);
    }

    public function test_activity_log_cannot_be_edited_or_deleted(): void
    {
        $log = ActivityLog::record('test');
        try {
            $log->update(['action' => 'x']);
            $this->fail('update allowed');
        } catch (LogicException) {
        }
        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_product_crud_with_offers_and_template(): void
    {
        $this->actingAs($this->owner)->post('/admin/products', [
            'internal_name' => 'Cream', 'display_name' => 'كريم', 'sku' => 'CR', 'color' => '#ff0000', 'unit_cost' => 10,
            'priority' => 2, 'is_active' => 1, 'whatsapp_template' => 'Hello {customer_name}',
            'offers' => [['qty_paid' => 1, 'qty_free' => 0, 'price' => 99], ['qty_paid' => 3, 'qty_free' => 2, 'price' => 249]],
            'upsells' => [['name' => 'Soap', 'price' => 20]],
        ])->assertRedirect('/admin/products');
        $p = Product::where('sku', 'CR')->first();
        $this->assertSame(2, $p->offers()->count());
        $this->assertSame('3 + 2', $p->offers()->where('qty_paid', 3)->first()->label());
        $this->assertSame('Hello {customer_name}', $p->whatsappTemplate->body);
        $this->actingAs($this->agent)->post('/admin/products', [])->assertForbidden();
    }

    public function test_only_owner_can_delete_users_and_admin_cannot_create_owner(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->delete("/admin/users/{$this->agent->id}")->assertForbidden();
        $this->actingAs($admin)->post('/admin/users', ['name' => 'X', 'email' => 'x@x.test', 'role' => 'owner', 'password' => 'password123'])->assertSessionHasErrors('role');
        $this->actingAs($this->owner)->delete("/admin/users/{$this->agent->id}")->assertRedirect();
        $this->assertNull(User::find($this->agent->id));
    }

    public function test_store_api_key_is_shown_once_and_stored_hashed(): void
    {
        $this->actingAs($this->owner)->post('/admin/stores', ['name' => 'New shop'])->assertSessionHas('new_key');
        $key = session('new_key')['key'];
        $this->assertDatabaseMissing('store_api_keys', ['key_hash' => $key]);
        $this->assertDatabaseHas('store_api_keys', ['key_hash' => hash('sha256', $key)]);
    }

    public function test_every_page_renders_in_three_languages(): void
    {
        $order = $this->order();
        foreach (['ar', 'fr', 'en'] as $locale) {
            $this->owner->update(['locale' => $locale]);
            foreach (['/', '/queue', '/stats', '/admin/orders', '/admin/orders/create', '/admin/products', '/admin/products/create',
                '/admin/stores', '/admin/users', '/admin/blacklist', '/admin/activity', '/admin/settings', "/orders/{$order->id}"] as $url) {
                $this->actingAs($this->owner)->get($url)->assertOk();
            }
        }
        $this->owner->update(['locale' => 'ar']);
        $this->actingAs($this->owner)->get('/queue')->assertSee('dir="rtl"', false)->assertSee('لائحة التأكيد');
    }
}
