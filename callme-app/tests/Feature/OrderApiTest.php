<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private string $key;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $store = Store::create(['name' => 'Store X', 'is_active' => true]);
        $this->key = $store->issueApiKey();
        $this->product = Product::create(['internal_name' => 'Gel', 'display_name' => 'جل المفاصل', 'sku' => 'GEL', 'color' => '#00ff00', 'unit_cost' => 20]);
        $this->product->offers()->createMany([
            ['qty_paid' => 1, 'qty_free' => 0, 'price' => 149],
            ['qty_paid' => 2, 'qty_free' => 1, 'price' => 249],
        ]);
    }

    private function send(array $data = [], ?string $key = null)
    {
        return $this->withHeader('X-Api-Key', $key ?? $this->key)->postJson('/api/v1/orders', array_merge([
            'customer_name' => 'Hassan', 'phone' => '0612345678', 'city' => 'Casablanca', 'address' => 'Hay Hassani',
            'sku' => 'GEL', 'quantity' => 2, 'utm_source' => 'tiktok', 'ttclid' => 'abc',
        ], $data));
    }

    public function test_rejects_missing_or_wrong_key(): void
    {
        $this->postJson('/api/v1/orders', [])->assertStatus(401);
        $this->send([], 'cm_wrong')->assertStatus(401);
    }

    public function test_creates_a_clean_order_in_the_queue(): void
    {
        $this->send()->assertCreated()->assertJson(['status' => 'new']);
        $order = Order::with('items')->first();
        $this->assertSame('+212612345678', $order->phone);
        $this->assertSame('tiktok', $order->source);
        $this->assertFalse($order->is_fake);
        $this->assertEquals(249, $order->total_price);
        $this->assertSame('2 + 1 جل المفاصل – 249 درهم', $order->note);
        $this->assertSame('Store X – TikTok', $order->storeLabel());
        $this->assertSame(1, Order::inQueue()->count());
    }

    public function test_items_array_and_explicit_offer(): void
    {
        $offer = $this->product->offers()->where('qty_paid', 1)->first();
        $this->send(['sku' => null, 'items' => [['sku' => 'GEL', 'offer_id' => $offer->id]]])->assertCreated();
        $this->assertEquals(149, Order::first()->total_price);
    }

    public function test_no_tracking_goes_to_fake_list_when_setting_on(): void
    {
        $this->send(['utm_source' => null, 'ttclid' => null])->assertCreated();
        $order = Order::first();
        $this->assertTrue($order->is_fake);
        $this->assertSame('no_tracking', $order->risk_flag);
        $this->assertSame(0, Order::inQueue()->count());
    }

    public function test_no_tracking_is_accepted_when_setting_off(): void
    {
        Setting::set('fake_require_tracking', false);
        $this->send(['utm_source' => null, 'ttclid' => null])->assertCreated();
        $this->assertFalse(Order::first()->is_fake);
    }

    public function test_invalid_phone_goes_to_fake_list(): void
    {
        $this->send(['phone' => '12345'])->assertCreated();
        $this->assertSame('invalid_phone', Order::first()->risk_flag);
        $this->assertTrue(Order::first()->is_fake);
    }

    public function test_blacklisted_phone_goes_to_fake_list(): void
    {
        Blacklist::create(['phone' => '+212612345678']);
        $this->send()->assertCreated();
        $this->assertSame('blacklisted', Order::first()->risk_flag);
    }

    public function test_duplicate_same_phone_same_product_is_flagged(): void
    {
        $this->send(['phone' => '0612345678'])->assertCreated();
        $this->send(['phone' => '+212 612345678'])->assertCreated()->assertJson(['status' => 'duplicate']);
        $second = Order::latest('id')->first();
        $this->assertSame('duplicate', $second->status);
        $this->assertSame(Order::oldest('id')->first()->id, $second->duplicate_of_id);
        $this->assertSame(1, Order::inQueue()->count());
    }

    public function test_duplicate_outside_window_is_a_new_order(): void
    {
        $this->send()->assertCreated();
        Order::query()->update(['created_at' => now()->subHours(30)]);
        $this->send()->assertCreated()->assertJson(['status' => 'new']);
    }

    public function test_merge_mode_adds_note_to_first_order(): void
    {
        Setting::set('duplicate_action', 'merge');
        $this->send()->assertCreated();
        $this->send()->assertCreated();
        $this->assertSame(1, Order::oldest('id')->first()->notes()->count());
    }

    public function test_honeypot_marks_bot_but_answers_normally(): void
    {
        $this->send(['website' => 'http://spam'])->assertCreated()->assertJson(['status' => 'new']);
        $this->assertSame('bot', Order::first()->risk_flag);
        $this->assertTrue(Order::first()->is_fake);
    }

    public function test_same_external_id_is_not_created_twice(): void
    {
        $this->send(['external_id' => 'A1'])->assertCreated();
        $this->send(['external_id' => 'A1'])->assertOk()->assertJson(['duplicate_request' => true]);
        $this->assertSame(1, Order::count());
    }

    public function test_validation_errors(): void
    {
        $this->send(['customer_name' => '', 'phone' => ''])->assertStatus(422)->assertJsonValidationErrors(['customer_name', 'phone']);
    }

    public function test_revoked_key_is_refused(): void
    {
        Store::first()->apiKeys()->update(['revoked_at' => now()]);
        $this->send()->assertStatus(401);
    }

    public function test_rate_limit_per_customer_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->send(['ip' => '10.0.0.9', 'external_id' => "r$i"])->assertSuccessful();
        }
        $this->send(['ip' => '10.0.0.9', 'external_id' => 'r9'])->assertStatus(429);
    }
}
