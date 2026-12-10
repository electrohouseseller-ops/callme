@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
<h1 class="mb-4 text-2xl font-extrabold">{{ __('Today') }}</h1>
<div class="grid grid-cols-2 gap-3 md:grid-cols-5">
    @foreach ([
        ['today', __('Orders received'), 'text-slate-800'],
        ['fake_today', __('Fake orders'), 'text-slate-500'],
        ['queue', __('Waiting in queue'), 'text-indigo-700'],
        ['confirmed_today', __('Confirmed'), 'text-green-700'],
        ['cancelled_today', __('Cancelled'), 'text-red-700'],
    ] as [$key, $label, $color])
        <div class="card p-4">
            <div class="text-sm font-bold text-slate-500">{{ $label }}</div>
            <div class="mt-1 text-3xl font-extrabold {{ $color }}">{{ $counts[$key] }}</div>
        </div>
    @endforeach
</div>
<div class="mt-6 flex flex-wrap gap-2">
    <a href="{{ route('queue') }}" class="btn btn-primary">{{ __('Open the queue') }}</a>
    <a href="{{ route('admin.orders.create') }}" class="btn btn-light">{{ __('New manual order') }}</a>
    <a href="{{ route('admin.orders.index', ['tab' => 'fake']) }}" class="btn btn-light">{{ __('Fake orders') }}</a>
</div>
<p class="mt-6 text-sm text-slate-500">{{ __('Full reports and profit arrive in phase 4.') }}</p>
@endsection
