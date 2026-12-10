<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Store;
use App\Models\StoreApiKey;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function index()
    {
        return view('admin.stores.index', ['stores' => Store::with(['apiKeys' => fn ($q) => $q->whereNull('revoked_at')])->withCount('orders')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'website' => 'nullable|url|max:255']);
        $store = Store::create($data + ['is_active' => true]);
        $plain = $store->issueApiKey('default');
        ActivityLog::record('store.created', $store, null, $data);

        return redirect()->route('admin.stores.index')->with('new_key', ['store' => $store->name, 'key' => $plain]);
    }

    public function update(Request $request, Store $store)
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'website' => 'nullable|url|max:255', 'is_active' => 'boolean']);
        $old = $store->toArray();
        $store->update(['name' => $data['name'], 'website' => $data['website'] ?? null, 'is_active' => $request->boolean('is_active')]);
        ActivityLog::record('store.updated', $store, $old, $store->toArray());

        return back()->with('status', __('Store saved.'));
    }

    public function newKey(Store $store)
    {
        $plain = $store->issueApiKey('key '.now()->format('Y-m-d'));
        ActivityLog::record('store.key_created', $store);

        return redirect()->route('admin.stores.index')->with('new_key', ['store' => $store->name, 'key' => $plain]);
    }

    public function revokeKey(Store $store, StoreApiKey $key)
    {
        abort_unless($key->store_id === $store->id, 404);
        $key->update(['revoked_at' => now()]);
        ActivityLog::record('store.key_revoked', $store, null, ['prefix' => $key->prefix]);

        return back()->with('status', __('Key revoked.'));
    }
}
