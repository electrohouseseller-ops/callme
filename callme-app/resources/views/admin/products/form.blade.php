@extends('layouts.app')
@section('title', $product->exists ? __('Edit product') : __('New product'))
@section('content')
@php
    $offers = old('offers', $product->exists ? $product->offers->map->only('id', 'qty_paid', 'qty_free', 'price')->values()->all() : [['id' => null, 'qty_paid' => 1, 'qty_free' => 0, 'price' => '']]);
    $upsells = old('upsells', $product->exists ? $product->upsells->map->only('id', 'name', 'price', 'upsell_product_id')->values()->all() : []);
@endphp
<div class="mx-auto max-w-3xl">
<h1 class="mb-4 text-2xl font-extrabold">{{ $product->exists ? __('Edit product') : __('New product') }}</h1>
<form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="space-y-4"
      x-data="{ offers: @js(array_values($offers)), upsells: @js(array_values($upsells)) }">
    @csrf @if ($product->exists) @method('PUT') @endif
    <div class="card grid gap-3 p-5 sm:grid-cols-2">
        <div><label class="label">{{ __('Display name') }} <span class="font-normal text-slate-400">({{ __('what agents and customers see') }})</span></label><input name="display_name" class="input" value="{{ old('display_name', $product->display_name) }}" required></div>
        <div><label class="label">{{ __('Internal name') }}</label><input name="internal_name" class="input" value="{{ old('internal_name', $product->internal_name) }}" required></div>
        <div><label class="label">SKU</label><input name="sku" class="input" dir="ltr" value="{{ old('sku', $product->sku) }}"></div>
        <div><label class="label">{{ __('Color') }}</label><input type="color" name="color" class="h-10 w-20 rounded" value="{{ old('color', $product->color) }}"></div>
        <div><label class="label">{{ __('Unit cost') }} ({{ \App\Models\Setting::get('currency') }})</label><input name="unit_cost" type="number" step="0.01" min="0" class="input" value="{{ old('unit_cost', $product->unit_cost) }}"></div>
        <div><label class="label">{{ __('Weight (kg)') }}</label><input name="weight" type="number" step="0.001" min="0" class="input" value="{{ old('weight', $product->weight) }}"></div>
        <div><label class="label">{{ __('Priority (labels sorting)') }}</label><input name="priority" type="number" min="0" class="input" value="{{ old('priority', $product->priority) }}"></div>
        <div><label class="label">{{ __('Default delivery company') }}</label><input name="default_provider" class="input" value="{{ old('default_provider', $product->default_provider) }}" placeholder="{{ __('Set up in phase 2') }}"></div>
        <label class="flex items-center gap-2 font-bold"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> {{ __('Active') }}</label>
    </div>

    <div class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-extrabold">{{ __('Offers') }}</h2>
            <button type="button" class="btn btn-light" @click="offers.push({id: null, qty_paid: offers.length + 1, qty_free: 0, price: ''})">+ {{ __('Add offer') }}</button></div>
        <template x-for="(o, i) in offers" :key="i">
            <div class="mb-2 grid grid-cols-[1fr_1fr_1fr_auto] items-end gap-2">
                <input type="hidden" :name="`offers[${i}][id]`" :value="o.id">
                <div><label class="label">{{ __('Paid qty') }}</label><input class="input" type="number" min="1" :name="`offers[${i}][qty_paid]`" x-model="o.qty_paid" required></div>
                <div><label class="label">{{ __('Free qty') }}</label><input class="input" type="number" min="0" :name="`offers[${i}][qty_free]`" x-model="o.qty_free"></div>
                <div><label class="label">{{ __('Price') }}</label><input class="input" type="number" step="0.01" min="0" :name="`offers[${i}][price]`" x-model="o.price" required></div>
                <button type="button" class="btn btn-light text-red-600" @click="offers.splice(i, 1)">✕</button>
            </div>
        </template>
        <p class="text-xs text-slate-500">{{ __('Example: 2 paid + 1 free for 249.') }}</p>
    </div>

    <div class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-extrabold">{{ __('Add-ons') }}</h2>
            <button type="button" class="btn btn-light" @click="upsells.push({id: null, name: '', price: '', upsell_product_id: ''})">+ {{ __('Add add-on') }}</button></div>
        <template x-for="(u, i) in upsells" :key="i">
            <div class="mb-2 grid grid-cols-[2fr_1fr_2fr_auto] items-end gap-2">
                <input type="hidden" :name="`upsells[${i}][id]`" :value="u.id">
                <div><label class="label">{{ __('Name') }}</label><input class="input" :name="`upsells[${i}][name]`" x-model="u.name" required></div>
                <div><label class="label">{{ __('Price') }}</label><input class="input" type="number" step="0.01" min="0" :name="`upsells[${i}][price]`" x-model="u.price" required></div>
                <div><label class="label">{{ __('Linked product') }}</label>
                    <select class="input" :name="`upsells[${i}][upsell_product_id]`" x-model="u.upsell_product_id"><option value="">—</option>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->display_name }}</option>@endforeach</select></div>
                <button type="button" class="btn btn-light text-red-600" @click="upsells.splice(i, 1)">✕</button>
            </div>
        </template>
    </div>

    <div class="card p-5">
        <h2 class="mb-2 font-extrabold">{{ __('WhatsApp message for this product') }}</h2>
        <textarea name="whatsapp_template" rows="5" class="input" placeholder="{{ __('Empty = use the default message from Settings') }}">{{ old('whatsapp_template', $product->whatsappTemplate?->body) }}</textarea>
        <p class="mt-1 text-xs text-slate-500" dir="ltr">{{ implode(' ', \App\Services\WhatsappMessage::VARIABLES) }}</p>
    </div>
    <div class="flex gap-2">
        <button class="btn btn-primary">{{ __('Save') }}</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-light">{{ __('Back') }}</a>
    </div>
</form>
@if ($product->exists && $product->is_active)
<form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="mt-4">@csrf @method('DELETE')
    <button class="text-sm font-bold text-red-600">{{ __('Deactivate this product') }}</button>
</form>
@endif
</div>
@endsection
