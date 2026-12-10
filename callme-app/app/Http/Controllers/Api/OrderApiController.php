<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StoreApiKey;
use App\Services\OrderIntakeService;
use Illuminate\Http\Request;

class OrderApiController extends Controller
{
    /**
     * POST /api/v1/orders
     * Header: X-Api-Key: <store key>  (or Authorization: Bearer <key>)
     */
    public function store(Request $request, OrderIntakeService $intake)
    {
        $key = StoreApiKey::findActive($request->header('X-Api-Key') ?: $request->bearerToken());
        if (! $key) {
            return response()->json(['message' => 'Invalid or missing API key.'], 401);
        }

        $data = $request->validate([
            'external_id' => 'nullable|string|max:100',
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:40',
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:1000',
            'note' => 'nullable|string|max:1000',
            'total_price' => 'nullable|numeric|min:0',
            // Either a list of items...
            'items' => 'nullable|array|max:20',
            'items.*.sku' => 'nullable|string|max:100',
            'items.*.product_id' => 'nullable|integer',
            'items.*.offer_id' => 'nullable|integer',
            'items.*.quantity' => 'nullable|integer|min:1|max:1000',
            'items.*.name' => 'nullable|string|max:255',
            'items.*.price' => 'nullable|numeric|min:0',
            // ...or one product in flat fields
            'sku' => 'nullable|string|max:100',
            'product_id' => 'nullable|integer',
            'offer_id' => 'nullable|integer',
            'quantity' => 'nullable|integer|min:1|max:1000',
            'product_name' => 'nullable|string|max:255',
            'upsell_ids' => 'nullable|array|max:10',
            'upsell_ids.*' => 'integer',
            'utm_source' => 'nullable|string|max:255',
            'utm_medium' => 'nullable|string|max:255',
            'utm_campaign' => 'nullable|string|max:255',
            'fbclid' => 'nullable|string|max:500',
            'ttclid' => 'nullable|string|max:500',
            'ip' => 'nullable|ip',
            'user_agent' => 'nullable|string|max:1000',
        ]);

        // The same store sending the same order twice returns the first one.
        if (! empty($data['external_id'])) {
            $existing = Order::where('store_id', $key->store_id)->where('external_id', $data['external_id'])->first();
            if ($existing) {
                return response()->json(['id' => $existing->reference, 'status' => $existing->status, 'duplicate_request' => true], 200);
            }
        }

        if (empty($data['items']) && (! empty($data['sku']) || ! empty($data['product_id']) || ! empty($data['product_name']))) {
            $data['items'] = [[
                'sku' => $data['sku'] ?? null, 'product_id' => $data['product_id'] ?? null, 'offer_id' => $data['offer_id'] ?? null,
                'quantity' => $data['quantity'] ?? 1, 'name' => $data['product_name'] ?? null,
            ]];
        }
        $data['customer_note'] = $data['note'] ?? null;
        $data['ip'] = $data['ip'] ?? $request->ip();
        $data['user_agent'] = $data['user_agent'] ?? $request->userAgent();

        // Honeypot: real forms leave the hidden "website" field empty.
        $honeypot = filled($request->input('website')) || filled($request->input('hp'));

        $order = $intake->create($data, $key->store, ['via' => 'api', 'honeypot' => $honeypot]);
        $key->forceFill(['last_used_at' => now()])->saveQuietly();

        // Bots get the same answer as everyone, so they learn nothing.
        return response()->json(['id' => $order->reference, 'status' => $honeypot ? 'new' : $order->status], 201);
    }
}
