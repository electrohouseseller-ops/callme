@extends('layouts.app')
@section('title', __('Stats'))
@section('content')
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <h1 class="text-2xl font-extrabold">{{ __('Agent stats') }}</h1>
    <form class="flex flex-wrap items-end gap-2">
        <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="input"></div>
        <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="input"></div>
        <button class="btn btn-light">{{ __('Show') }}</button>
    </form>
</div>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Agent') }}</th><th>{{ __('Calls') }}</th><th>{{ __('Confirmed') }}</th><th>{{ __('Confirmation rate') }}</th><th>{{ __('Average time per order') }}</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><span class="me-1 inline-block h-2 w-2 rounded-full {{ $r['online'] ? 'bg-green-500' : 'bg-slate-300' }}"></span>{{ $r['agent']->name }}</td>
                <td>{{ $r['calls'] }}</td>
                <td>{{ $r['confirmed'] }}</td>
                <td>{{ $r['rate'] }}%</td>
                <td>{{ $r['avg_seconds'] ? gmdate($r['avg_seconds'] >= 3600 ? 'H:i:s' : 'i:s', $r['avg_seconds']) : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-slate-500">{{ __('No agents yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="mt-2 text-xs text-slate-500">{{ __('Confirmation rate = confirmed ÷ orders with a final answer (confirmed, cancelled or unreachable).') }}</p>
@endsection
