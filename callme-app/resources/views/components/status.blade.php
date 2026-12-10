@props(['status'])
<span {{ $attributes->merge(['class' => 'inline-block whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-bold text-white']) }} style="background: {{ \App\Models\OrderStatus::color($status) }}">{{ \App\Models\OrderStatus::label($status) }}</span>
