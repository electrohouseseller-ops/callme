@php $currency = \App\Models\Setting::get('currency'); $me = auth()->user(); @endphp
@forelse ($orders as $order)
    @php $item = $order->mainItem(); $locked = $order->isLockedFor($me); @endphp
    <a href="{{ route('orders.show', $order) }}" class="card relative flex overflow-hidden transition hover:ring-indigo-300 {{ $locked ? 'opacity-60' : '' }}">
        <span class="w-2 shrink-0" style="background: {{ $order->productColor() }}"></span>
        <div class="min-w-0 flex-1 p-3">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="truncate text-base font-extrabold">{{ $item?->product?->display_name ?? $item?->name ?? '—' }}</div>
                    <div class="text-sm text-slate-600">
                        <bdi dir="ltr" class="font-bold">{{ $item?->offerLabel() }}</bdi>
                        @if ($order->items->where('is_upsell', true)->count()) <span class="text-xs text-indigo-600">+ {{ $order->items->where('is_upsell', true)->pluck('name')->join(', ') }}</span>@endif
                    </div>
                </div>
                <div class="shrink-0 text-end">
                    <div class="text-lg font-extrabold" dir="ltr">{{ \App\Services\OrderNoteBuilder::money($order->total_price) }} <span class="text-xs">{{ $currency }}</span></div>
                    <x-status :status="$order->status" />
                </div>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                <span class="font-bold text-slate-700">📍 {{ $order->city ?: '—' }}</span>
                <span>{{ $order->store?->name ?? __('Manual') }} – <x-source :source="$order->source" /></span>
                <span title="{{ __('Call attempts') }}">📞 {{ $order->attempts }}</span>
                <span title="{{ __('Waiting') }}">⏱ {{ $order->created_at->diffForHumans(null, true, true) }}</span>
                @if ($order->status === 'call_back_later' && $order->callback_at)<span class="font-bold text-violet-700">↻ {{ $order->callback_at->format('d/m H:i') }}</span>@endif
                @if ($locked)<span class="font-bold text-amber-700">🔒 {{ $order->locker?->name }}</span>@endif
                @if ($me->isManager() && $order->assignee)<span>👤 {{ $order->assignee->name }}</span>@endif
            </div>
        </div>
    </a>
@empty
    <div class="card p-10 text-center text-slate-500">{{ __('No orders waiting. New orders appear here automatically.') }}</div>
@endforelse
