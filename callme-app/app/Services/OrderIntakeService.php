<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Blacklist;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Models\ProductUpsell;
use App\Models\Setting;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderIntakeService
{
    /**
     * Creates an order from any source (API, manual form, later CSV / Sheets / webhooks).
     *
     * $data keys: customer_name, phone, city, address, customer_note, external_id, total_price,
     *   items[] (product_id|sku, offer_id, quantity, name, price), upsell_ids[],
     *   utm_source, utm_medium, utm_campaign, fbclid, ttclid, ip, user_agent.
     * $options: via (api|manual|csv), honeypot (bool), skip_tracking_rule (bool), user_id.
     */
    public function create(array $data, ?Store $store, array $options = []): Order
    {
        $via = $options['via'] ?? 'api';

        return DB::transaction(function () use ($data, $store, $options, $via) {
            $phone = PhoneNormalizer::normalize($data['phone'] ?? null);

            $order = new Order([
                'reference' => 'TMP-'.Str::random(12),
                'store_id' => $store?->id,
                'external_id' => $data['external_id'] ?? null,
                'customer_name' => trim((string) ($data['customer_name'] ?? '')) ?: '—',
                'phone' => $phone ?? Str::limit(preg_replace('/\s+/', '', (string) ($data['phone'] ?? '')), 28, ''),
                'phone_raw' => isset($data['phone']) ? Str::limit((string) $data['phone'], 48, '') : null,
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'customer_note' => $data['customer_note'] ?? null,
                'source' => SourceDetector::detect($data),
                'utm_source' => $data['utm_source'] ?? null,
                'utm_medium' => $data['utm_medium'] ?? null,
                'utm_campaign' => $data['utm_campaign'] ?? null,
                'fbclid' => $data['fbclid'] ?? null,
                'ttclid' => $data['ttclid'] ?? null,
                'ip' => $data['ip'] ?? null,
                'user_agent' => isset($data['user_agent']) ? Str::limit((string) $data['user_agent'], 490, '') : null,
                'created_via' => $via,
                'status' => 'new',
            ]);
            $order->save();
            $order->forceFill(['reference' => 'CM'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)])->save();

            $this->addItems($order, $data['items'] ?? [], $data['upsell_ids'] ?? []);
            $order->load('items.product');

            $sum = $order->items->sum(fn ($i) => (float) $i->price);
            $total = isset($data['total_price']) && (float) $data['total_price'] > 0 ? (float) $data['total_price'] : $sum;
            $order->total_price = $total;
            $order->note = OrderNoteBuilder::build($order);

            if ($phone) {
                $customer = Customer::firstOrNew(['phone' => $phone]);
                $customer->fill(array_filter([
                    'name' => $order->customer_name, 'city' => $order->city, 'address' => $order->address,
                ]));
                $customer->orders_count = ($customer->orders_count ?? 0) + 1;
                $customer->save();
                $order->customer_id = $customer->id;
            }

            $this->applyRiskRules($order, $phone, $options, $via);
            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id, 'from_status' => null, 'to_status' => $order->status,
                'user_id' => $options['user_id'] ?? null, 'comment' => $order->risk_flag, 'created_at' => now(),
            ]);
            ActivityLog::record('order.created', $order, null, [
                'via' => $via, 'status' => $order->status, 'risk_flag' => $order->risk_flag, 'total' => $order->total_price,
            ]);

            if (! $order->is_fake && $order->status === 'new') {
                AssignmentService::assign($order);
            }

            return $order->fresh(['items.product', 'store']);
        });
    }

    private function addItems(Order $order, array $items, array $upsellIds): void
    {
        foreach ($items as $row) {
            $product = null;
            if (! empty($row['product_id'])) {
                $product = Product::find($row['product_id']);
            } elseif (! empty($row['sku'])) {
                $product = Product::where('sku', $row['sku'])->first();
            }

            $offer = null;
            if ($product && ! empty($row['offer_id'])) {
                $offer = ProductOffer::where('product_id', $product->id)->find($row['offer_id']);
            }
            $qty = max(1, (int) ($row['quantity'] ?? 1));
            if ($product && ! $offer && empty($row['price'])) {
                $offer = $product->offers()->where('qty_paid', $qty)->first() ?? $product->offers()->first();
            }

            $order->items()->create([
                'product_id' => $product?->id,
                'offer_id' => $offer?->id,
                'name' => $product?->display_name ?? (string) ($row['name'] ?? __('Product')),
                'qty_paid' => $offer?->qty_paid ?? $qty,
                'qty_free' => $offer?->qty_free ?? max(0, (int) ($row['quantity_free'] ?? 0)),
                'price' => $offer?->price ?? (float) ($row['price'] ?? 0),
                'is_upsell' => false,
            ]);
        }

        foreach (array_filter((array) $upsellIds) as $id) {
            if ($upsell = ProductUpsell::find($id)) {
                $order->items()->create([
                    'product_id' => $upsell->upsell_product_id ?? $upsell->product_id,
                    'upsell_id' => $upsell->id,
                    'name' => $upsell->name,
                    'qty_paid' => 1,
                    'price' => $upsell->price,
                    'is_upsell' => true,
                ]);
            }
        }
    }

    private function applyRiskRules(Order $order, ?string $phone, array $options, string $via): void
    {
        $fake = function (string $flag) use ($order) {
            $order->is_fake = true;
            $order->risk_flag = $flag;
            $order->status = 'fake';
        };

        if (! empty($options['honeypot'])) {
            $fake('bot');

            return;
        }
        if (! $phone) {
            $fake('invalid_phone');

            return;
        }
        if (Blacklist::has($phone)) {
            $fake('blacklisted');

            return;
        }
        if ($via === 'api' && empty($options['skip_tracking_rule']) && Setting::get('fake_require_tracking')
            && ! SourceDetector::hasTracking($order->only(['utm_source', 'utm_medium', 'utm_campaign', 'fbclid', 'ttclid']))) {
            $fake('no_tracking');

            return;
        }

        $productIds = $order->items->pluck('product_id')->filter()->unique()->values();
        if ($productIds->isNotEmpty()) {
            $hours = (int) Setting::get('duplicate_window_hours', 24);
            $original = Order::where('phone', $phone)->where('id', '!=', $order->id)->where('is_fake', false)
                ->where('status', '!=', 'duplicate')
                ->where('created_at', '>=', now()->subHours($hours))
                ->whereHas('items', fn ($q) => $q->whereIn('product_id', $productIds))
                ->oldest('id')->first();
            if ($original) {
                $order->status = 'duplicate';
                $order->risk_flag = 'duplicate';
                $order->duplicate_of_id = $original->id;
                if (Setting::get('duplicate_action') === 'merge') {
                    OrderNote::create([
                        'order_id' => $original->id,
                        'body' => __('Customer ordered again (:ref): :note', ['ref' => $order->reference, 'note' => $order->note]),
                    ]);
                }
            }
        }
    }
}
