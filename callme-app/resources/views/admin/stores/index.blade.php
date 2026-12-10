@extends('layouts.app')
@section('title', __('Stores'))
@section('content')
<h1 class="mb-4 text-2xl font-extrabold">{{ __('Stores') }}</h1>
@if (session('new_key'))
    <div class="mb-4 rounded-lg bg-amber-50 p-4 ring-1 ring-amber-300">
        <div class="font-bold">{{ __('New API key for :store. Copy it now: it will not be shown again.', ['store' => session('new_key')['store']]) }}</div>
        <input readonly class="input mt-2 font-mono" dir="ltr" value="{{ session('new_key')['key'] }}" onclick="this.select()">
    </div>
@endif
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        @forelse ($stores as $store)
            <div class="card p-4">
                <form method="POST" action="{{ route('admin.stores.update', $store) }}" class="flex flex-wrap items-end gap-2">@csrf @method('PUT')
                    <div class="flex-1"><label class="label">{{ __('Name') }}</label><input name="name" class="input" value="{{ $store->name }}" required></div>
                    <div class="flex-1"><label class="label">{{ __('Website') }}</label><input name="website" class="input" dir="ltr" value="{{ $store->website }}"></div>
                    <label class="flex items-center gap-1 text-sm font-bold"><input type="checkbox" name="is_active" value="1" @checked($store->is_active)> {{ __('Active') }}</label>
                    <button class="btn btn-light">{{ __('Save') }}</button>
                </form>
                <div class="mt-3 text-sm text-slate-500">{{ __('Orders') }}: {{ $store->orders_count }} · {{ __('Store ID') }}: {{ $store->id }}</div>
                <div class="mt-3 space-y-1">
                    @foreach ($store->apiKeys as $key)
                        <div class="flex items-center justify-between rounded bg-slate-50 px-3 py-1.5 text-sm">
                            <span class="font-mono" dir="ltr">{{ $key->prefix }}…</span>
                            <span class="text-xs text-slate-500">{{ __('Last used') }}: {{ $key->last_used_at?->diffForHumans() ?? '—' }}</span>
                            <form method="POST" action="{{ route('admin.stores.keys.revoke', [$store, $key]) }}">@csrf @method('DELETE')<button class="text-xs font-bold text-red-600">{{ __('Revoke') }}</button></form>
                        </div>
                    @endforeach
                    <form method="POST" action="{{ route('admin.stores.keys.store', $store) }}">@csrf<button class="text-sm font-bold text-indigo-700">+ {{ __('New API key') }}</button></form>
                </div>
            </div>
        @empty
            <div class="card p-8 text-center text-slate-500">{{ __('No stores yet.') }}</div>
        @endforelse
    </div>
    <div class="space-y-4">
        <form method="POST" action="{{ route('admin.stores.store') }}" class="card space-y-3 p-4">@csrf
            <h2 class="font-extrabold">{{ __('Add a store') }}</h2>
            <div><label class="label">{{ __('Name') }}</label><input name="name" class="input" required></div>
            <div><label class="label">{{ __('Website') }}</label><input name="website" class="input" dir="ltr" placeholder="https://"></div>
            <button class="btn btn-primary w-full">{{ __('Create store and API key') }}</button>
        </form>
        <div class="card p-4 text-sm">
            <h2 class="mb-2 font-extrabold">{{ __('How a store sends orders') }}</h2>
            <p class="mb-2 text-slate-600">{{ __('Your landing page or developer sends each order to this address with the store API key:') }}</p>
            <pre class="overflow-x-auto rounded bg-slate-900 p-3 text-xs text-green-300" dir="ltr">POST {{ url('/api/v1/orders') }}
X-Api-Key: cm_xxxxx
Content-Type: application/json

{
  "external_id": "1001",
  "customer_name": "Hassan",
  "phone": "0612345678",
  "city": "Casablanca",
  "address": "Hay Hassani",
  "sku": "GEL-01",
  "quantity": 2,
  "utm_source": "tiktok",
  "ttclid": "...",
  "website": ""
}</pre>
            <p class="mt-2 text-xs text-slate-500">{{ __('"website" is a hidden trap field: real forms leave it empty, bots fill it.') }}</p>
        </div>
    </div>
</div>
@endsection
