@extends('layouts.app')
@section('title', __('Orders'))
@section('content')
@php $currency = \App\Models\Setting::get('currency'); @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-extrabold">{{ __('Orders') }}</h1>
    <a href="{{ route('admin.orders.create') }}" class="btn btn-primary">+ {{ __('New manual order') }}</a>
</div>
<div class="mb-3 flex flex-wrap gap-1">
    @foreach (['all' => __('All'), 'queue' => __('Queue'), 'confirmed' => __('Confirmed'), 'cancelled' => __('Cancelled'), 'no_answer' => __('Unreachable'), 'fake' => __('Fake orders').' ('.$fakeCount.')', 'duplicate' => __('Duplicates')] as $key => $label)
        <a href="{{ route('admin.orders.index', ['tab' => $key]) }}" class="rounded-lg px-3 py-1.5 text-sm font-bold {{ $tab === $key ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">{{ $label }}</a>
    @endforeach
</div>
<form class="mb-3 flex flex-wrap gap-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input name="search" value="{{ request('search') }}" class="input w-56" placeholder="{{ __('Phone, name or reference') }}">
    <select name="store_id" class="input w-auto"><option value="">{{ __('All stores') }}</option>@foreach ($stores as $s)<option value="{{ $s->id }}" @selected(request('store_id') == $s->id)>{{ $s->name }}</option>@endforeach</select>
    <select name="source" class="input w-auto"><option value="">{{ __('All sources') }}</option>@foreach (\App\Models\Order::SOURCES as $k => $v)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $v }}</option>@endforeach</select>
    <button class="btn btn-light">{{ __('Filter') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th></th><th>{{ __('Reference') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Order') }}</th><th>{{ __('Store') }}</th><th>{{ __('Status') }}</th><th>{{ __('Agent') }}</th><th>{{ __('Date') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td class="w-1 p-0"><span class="block h-10 w-1.5" style="background: {{ $order->productColor() }}"></span></td>
                <td class="font-mono"><a class="text-indigo-700 hover:underline" href="{{ route('orders.show', $order) }}">{{ $order->reference }}</a></td>
                <td><div class="font-bold">{{ $order->customer_name }}</div><div class="font-mono text-xs" dir="ltr">{{ $order->phone }}</div><div class="text-xs text-slate-500">{{ $order->city }}</div></td>
                <td class="max-w-xs"><div>{{ $order->note }}</div><div class="text-xs font-bold" dir="ltr">{{ \App\Services\OrderNoteBuilder::money($order->total_price) }} {{ $currency }}</div></td>
                <td class="whitespace-nowrap">{{ $order->store?->name ?? __('Manual') }} – <x-source :source="$order->source" /></td>
                <td><x-status :status="$order->status" />@if ($order->risk_flag)<div class="mt-1 text-xs text-slate-500">⚠ {{ __('risk.'.$order->risk_flag) }}</div>@endif</td>
                <td>
                    <form method="POST" action="{{ route('admin.orders.assign', $order) }}">@csrf
                        <select name="assigned_to" class="rounded border-slate-200 text-xs" onchange="this.form.submit()">
                            <option value="">—</option>
                            @foreach ($agents as $a)<option value="{{ $a->id }}" @selected($order->assigned_to === $a->id)>{{ $a->name }}</option>@endforeach
                        </select>
                    </form>
                </td>
                <td class="whitespace-nowrap text-xs">{{ $order->created_at->format('d/m H:i') }}</td>
                <td>
                    @if ($order->is_fake || $order->status === 'duplicate')
                        <form method="POST" action="{{ route('admin.orders.restore', $order) }}">@csrf<button class="btn btn-light whitespace-nowrap px-2 py-1 text-xs">↩ {{ __('To queue') }}</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="py-8 text-center text-slate-500">{{ __('No orders.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
