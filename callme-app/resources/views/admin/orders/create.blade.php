@extends('layouts.app')
@section('title', __('New manual order'))
@section('content')
@php
    $currency = \App\Models\Setting::get('currency');
    $productsJson = $products->map(fn ($p) => ['id' => $p->id, 'name' => $p->display_name,
        'offers' => $p->offers->map(fn ($o) => ['id' => $o->id, 'label' => $o->label().' – '.\App\Services\OrderNoteBuilder::money($o->price).' '.$currency]),
        'upsells' => $p->upsells->map(fn ($u) => ['id' => $u->id, 'label' => '+ '.$u->name.' ('.\App\Services\OrderNoteBuilder::money($u->price).' '.$currency.')'])]);
@endphp
<div class="mx-auto max-w-2xl">
<h1 class="mb-4 text-2xl font-extrabold">{{ __('New manual order') }}</h1>
<form method="POST" action="{{ route('admin.orders.store') }}" class="card space-y-4 p-5"
      x-data="{ products: @js($productsJson), productId: '{{ old('product_id', $products->first()?->id) }}', get product() { return this.products.find(p => p.id == this.productId) } }">
    @csrf
    <div class="grid gap-3 sm:grid-cols-2">
        <div><label class="label">{{ __('Customer name') }}</label><input name="customer_name" class="input" value="{{ old('customer_name') }}" required></div>
        <div><label class="label">{{ __('Phone') }}</label><input name="phone" class="input" dir="ltr" value="{{ old('phone') }}" placeholder="06…" required></div>
        <div><label class="label">{{ __('City') }}</label><input name="city" class="input" value="{{ old('city') }}"></div>
        <div><label class="label">{{ __('Address') }}</label><input name="address" class="input" value="{{ old('address') }}"></div>
        <div><label class="label">{{ __('Store') }}</label>
            <select name="store_id" class="input"><option value="">{{ __('Manual') }}</option>@foreach ($stores as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Source') }}</label>
            <select name="source" class="input">@foreach (\App\Models\Order::SOURCES as $k => $v)<option value="{{ $k }}" @selected($k === 'other')>{{ $v }}</option>@endforeach</select></div>
    </div>
    @if ($products->isEmpty())
        <p class="rounded-lg bg-amber-50 p-3 text-sm">{{ __('Add a product first.') }} <a class="font-bold underline" href="{{ route('admin.products.create') }}">{{ __('New product') }}</a></p>
    @else
    <div class="grid gap-3 sm:grid-cols-2">
        <div><label class="label">{{ __('Product') }}</label>
            <select name="product_id" class="input" x-model="productId">@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->display_name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Offer') }}</label>
            <select name="offer_id" class="input"><template x-for="o in product?.offers ?? []" :key="o.id"><option :value="o.id" x-text="o.label"></option></template></select></div>
    </div>
    <div x-show="product?.upsells.length">
        <span class="label">{{ __('Add-ons') }}</span>
        <template x-for="u in product?.upsells ?? []" :key="u.id">
            <label class="me-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="upsell_ids[]" :value="u.id"> <span x-text="u.label"></span></label>
        </template>
    </div>
    @endif
    <div><label class="label">{{ __('Customer note') }}</label><textarea name="customer_note" rows="2" class="input">{{ old('customer_note') }}</textarea></div>
    <button class="btn btn-primary">{{ __('Create order') }}</button>
</form>
</div>
@endsection
