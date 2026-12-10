@extends('layouts.app')
@section('title', $order->reference)
@section('content')
@php
    $currency = \App\Models\Setting::get('currency');
    $disabled = $lockedByOther ? 'disabled' : '';
    $isOpen = in_array($order->status, \App\Models\OrderStatus::queueKeys(), true) && ! $order->is_fake;
@endphp
<div class="mx-auto max-w-3xl space-y-4" x-data="{ panel: null }">
    <div class="flex items-center justify-between gap-2">
        <form method="POST" action="{{ route('orders.release', $order) }}">@csrf
            <button class="text-sm font-bold text-slate-500 hover:text-slate-800">← {{ __('Back to queue') }}</button>
        </form>
        <div class="flex items-center gap-2 text-sm">
            <span class="font-mono font-bold">{{ $order->reference }}</span>
            <x-status :status="$order->status" />
        </div>
    </div>

    @if ($lockedByOther)
        <div class="rounded-lg bg-amber-50 px-4 py-3 text-sm font-bold text-amber-800 ring-1 ring-amber-200">🔒 {{ __(':name is working on this order. You can look, but not change it.', ['name' => $order->locker?->name]) }}</div>
    @endif
    @if ($order->risk_flag)
        <div class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white">⚠ {{ __('Risk') }}: {{ __('risk.'.$order->risk_flag) }}
            @if ($order->duplicateOf) — <a class="underline" href="{{ route('orders.show', $order->duplicateOf) }}">{{ $order->duplicateOf->reference }}</a>@endif
        </div>
    @endif

    {{-- Customer + contact --}}
    <div class="card overflow-hidden">
        <div class="h-2" style="background: {{ $order->productColor() }}"></div>
        <div class="p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <div class="text-xl font-extrabold">{{ $order->customer_name }}</div>
                    <div class="font-mono text-lg" dir="ltr">{{ $order->phone }}</div>
                    <div class="mt-1 text-sm text-slate-600">📍 <b>{{ $order->city ?: '—' }}</b> · {{ $order->address }}</div>
                </div>
                <div class="text-end text-xs text-slate-500">
                    <div>{{ $order->store?->name ?? __('Manual') }} – <x-source :source="$order->source" /></div>
                    <div>{{ $order->created_at->format('d/m/Y H:i') }} ({{ $order->created_at->diffForHumans() }})</div>
                    <div>📞 {{ __('Call attempts') }}: {{ $order->attempts }}</div>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <a href="tel:{{ $order->phone }}" class="btn btn-light py-3 text-base">📞 {{ __('Call') }}</a>
                <a href="{{ route('orders.whatsapp', $order) }}" target="_blank" rel="noopener" class="btn bg-green-600 py-3 text-base text-white hover:bg-green-700">💬 WhatsApp</a>
            </div>
        </div>
    </div>

    {{-- What was ordered --}}
    <div class="card p-4">
        <div class="mb-2 text-sm font-bold text-slate-500">{{ __('Order') }}</div>
        <div class="rounded-lg bg-slate-50 p-3 text-base font-bold">{{ $order->note }}</div>
        <ul class="mt-3 divide-y divide-slate-100 text-sm">
            @foreach ($order->items as $item)
                <li class="flex justify-between py-2">
                    <span>@if ($item->is_upsell)<span class="text-indigo-600">+</span>@endif {{ $item->product?->display_name ?? $item->name }} <b>(<bdi dir="ltr">{{ $item->offerLabel() }}</bdi>)</b></span>
                    <span dir="ltr">{{ \App\Services\OrderNoteBuilder::money($item->price) }} {{ $currency }}</span>
                </li>
            @endforeach
            <li class="flex justify-between py-2 text-base font-extrabold"><span>{{ __('Total') }}</span><span dir="ltr">{{ \App\Services\OrderNoteBuilder::money($order->total_price) }} {{ $currency }}</span></li>
        </ul>
        @if ($order->customer_note)<p class="mt-2 text-sm text-slate-600">💬 {{ $order->customer_note }}</p>@endif
    </div>

    {{-- One-tap actions --}}
    @if ($isOpen || auth()->user()->isManager())
    <div class="card p-4">
        <div class="mb-3 text-sm font-bold text-slate-500">{{ __('Result of the call') }}</div>
        <div class="grid grid-cols-2 gap-2">
            <form method="POST" action="{{ route('orders.action', $order) }}">@csrf
                <input type="hidden" name="action" value="confirmed"><input type="hidden" name="open_next" value="1">
                <button {{ $disabled }} class="btn w-full bg-green-600 py-4 text-base text-white hover:bg-green-700">✅ {{ __('Confirmed') }}</button>
            </form>
            <form method="POST" action="{{ route('orders.action', $order) }}">@csrf
                <input type="hidden" name="action" value="no_answer"><input type="hidden" name="open_next" value="1">
                <button {{ $disabled }} class="btn w-full bg-amber-500 py-4 text-base text-white hover:bg-amber-600">📵 {{ __('No answer') }}</button>
            </form>
            <button type="button" {{ $disabled }} @click="panel = panel === 'callback' ? null : 'callback'" class="btn w-full bg-violet-600 py-4 text-base text-white hover:bg-violet-700">↻ {{ __('Call back later') }}</button>
            <button type="button" {{ $disabled }} @click="panel = panel === 'cancel' ? null : 'cancel'" class="btn w-full bg-red-600 py-4 text-base text-white hover:bg-red-700">✖ {{ __('Cancel') }}</button>
        </div>
        <form x-show="panel === 'callback'" x-cloak method="POST" action="{{ route('orders.action', $order) }}" class="mt-3 flex flex-wrap items-end gap-2 rounded-lg bg-violet-50 p-3">@csrf
            <input type="hidden" name="action" value="call_back_later"><input type="hidden" name="open_next" value="1">
            <div class="flex-1"><label class="label">{{ __('When?') }}</label>
                <input type="datetime-local" name="callback_at" required class="input" value="{{ now()->addHours(2)->format('Y-m-d\TH:i') }}"></div>
            <button class="btn btn-primary">{{ __('Save') }}</button>
        </form>
        <form x-show="panel === 'cancel'" x-cloak method="POST" action="{{ route('orders.action', $order) }}" class="mt-3 flex flex-wrap items-end gap-2 rounded-lg bg-red-50 p-3">@csrf
            <input type="hidden" name="action" value="cancelled"><input type="hidden" name="open_next" value="1">
            <div class="flex-1"><label class="label">{{ __('Reason') }}</label>
                <select name="cancel_reason" class="input" required>
                    @foreach ($cancelReasons as $reason)<option value="{{ $reason }}">{{ __('reason.'.$reason) === 'reason.'.$reason ? $reason : __('reason.'.$reason) }}</option>@endforeach
                </select></div>
            <button class="btn btn-danger">{{ __('Cancel order') }}</button>
        </form>
    </div>
    @endif

    {{-- Edit details --}}
    <details class="card p-4" @if ($errors->has('phone')) open @endif>
        <summary class="cursor-pointer font-bold">✏️ {{ __('Edit customer, offer and add-ons') }}</summary>
        <form method="POST" action="{{ route('orders.details', $order) }}" class="mt-4 space-y-3">@csrf @method('PUT')
            <fieldset {{ $disabled }} class="space-y-3">
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="label">{{ __('Customer name') }}</label><input name="customer_name" class="input" value="{{ old('customer_name', $order->customer_name) }}" required></div>
                <div><label class="label">{{ __('Phone') }}</label><input name="phone" class="input" dir="ltr" value="{{ old('phone', $order->phone) }}" required></div>
                <div><label class="label">{{ __('City') }}</label><input name="city" class="input" value="{{ old('city', $order->city) }}"></div>
                <div><label class="label">{{ __('Address') }}</label><input name="address" class="input" value="{{ old('address', $order->address) }}"></div>
            </div>
            @foreach ($order->items->where('is_upsell', false) as $item)
                @if ($item->product && $item->product->offers->count())
                <div><label class="label">{{ __('Offer') }} – {{ $item->product->display_name }}</label>
                    <select name="items[{{ $item->id }}][offer_id]" class="input">
                        @foreach ($item->product->offers as $offer)
                            <option value="{{ $offer->id }}" @selected($item->offer_id === $offer->id)>{{ $offer->label() }} – {{ \App\Services\OrderNoteBuilder::money($offer->price) }} {{ $currency }}</option>
                        @endforeach
                    </select></div>
                @endif
            @endforeach
            @if ($upsells->count())
                <div><span class="label">{{ __('Add-ons') }}</span>
                    @php $chosen = $order->items->where('is_upsell', true)->pluck('upsell_id')->all(); @endphp
                    @foreach ($upsells as $u)
                        <label class="me-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="upsell_ids[]" value="{{ $u->id }}" @checked(in_array($u->id, $chosen))> + {{ $u->name }} ({{ \App\Services\OrderNoteBuilder::money($u->price) }} {{ $currency }})</label>
                    @endforeach
                </div>
            @endif
            <div><label class="label">{{ __('Order note') }}</label><textarea name="note" rows="2" class="input">{{ old('note', $order->note) }}</textarea>
                <p class="mt-1 text-xs text-slate-500">{{ __('Leave it as is and it is rebuilt from the offer automatically.') }}</p></div>
            <button class="btn btn-primary">{{ __('Save changes') }}</button>
            </fieldset>
        </form>
    </details>

    {{-- WhatsApp preview --}}
    <details class="card p-4">
        <summary class="cursor-pointer font-bold">💬 {{ __('WhatsApp message') }}</summary>
        <pre class="mt-3 whitespace-pre-wrap rounded-lg bg-green-50 p-3 font-sans text-sm">{{ $whatsappText }}</pre>
    </details>

    {{-- Notes --}}
    <div class="card p-4">
        <div class="mb-2 font-bold">{{ __('Internal notes') }}</div>
        <form method="POST" action="{{ route('orders.notes', $order) }}" class="flex gap-2">@csrf
            <input name="body" class="input" placeholder="{{ __('Write a note…') }}" required>
            <button class="btn btn-light">{{ __('Add') }}</button>
        </form>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($order->notes as $note)
                <li class="rounded-lg bg-slate-50 p-2"><b>{{ $note->user?->name ?? __('System') }}</b> <span class="text-xs text-slate-400">{{ $note->created_at->format('d/m H:i') }}</span><div>{{ $note->body }}</div></li>
            @endforeach
        </ul>
    </div>

    @if ($previousOrders->count())
    <div class="card p-4">
        <div class="mb-2 font-bold">{{ __('Other orders from this phone') }}</div>
        <ul class="space-y-1 text-sm">
            @foreach ($previousOrders as $p)
                <li class="flex justify-between"><span class="font-mono">{{ $p->reference }}</span><span>{{ $p->created_at->format('d/m/Y') }}</span><x-status :status="$p->status" /></li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- History --}}
    <details class="card p-4">
        <summary class="cursor-pointer font-bold">🕘 {{ __('History') }}</summary>
        <ul class="mt-3 space-y-1 text-sm">
            @foreach ($order->history as $h)
                <li>{{ $h->created_at?->format('d/m H:i') }} · <b>{{ $h->user?->name ?? __('System') }}</b> · {{ $h->from_status ? \App\Models\OrderStatus::label($h->from_status).' → ' : '' }}{{ \App\Models\OrderStatus::label($h->to_status) }} @if ($h->comment)<span class="text-slate-500">({{ $h->comment }})</span>@endif</li>
            @endforeach
        </ul>
    </details>

    @if (auth()->user()->isManager())
    <div class="card space-y-3 p-4">
        <div class="font-bold">{{ __('Manager tools') }}</div>
        @if ($order->is_fake || $order->status === 'duplicate')
            <form method="POST" action="{{ route('admin.orders.restore', $order) }}">@csrf
                <button class="btn btn-primary">{{ __('Move back to the queue') }}</button>
            </form>
        @endif
        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex flex-wrap gap-2">@csrf
            <select name="status" class="input w-auto">
                @foreach (\App\Models\OrderStatus::map() as $key => $s)<option value="{{ $key }}" @selected($order->status === $key)>{{ \App\Models\OrderStatus::label($key) }}</option>@endforeach
            </select>
            <button class="btn btn-light">{{ __('Set status') }}</button>
        </form>
        <div class="text-xs text-slate-500">IP: {{ $order->ip }} · UTM: {{ $order->utm_source }} / {{ $order->utm_medium }} / {{ $order->utm_campaign }} · {{ __('Via') }}: {{ $order->created_via }}</div>
    </div>
    @endif
</div>
@endsection
