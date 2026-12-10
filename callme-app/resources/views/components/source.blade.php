@props(['source'])
@php $colors = ['tiktok' => 'bg-black text-white', 'facebook' => 'bg-blue-600 text-white', 'instagram' => 'bg-pink-600 text-white', 'other' => 'bg-slate-200 text-slate-700']; @endphp
<span {{ $attributes->merge(['class' => 'inline-block rounded px-1.5 py-0.5 text-[11px] font-bold '.($colors[$source] ?? $colors['other'])]) }}>{{ \App\Models\Order::SOURCES[$source] ?? 'Other' }}</span>
