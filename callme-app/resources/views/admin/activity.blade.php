@extends('layouts.app')
@section('title', __('Activity log'))
@section('content')
<h1 class="mb-1 text-2xl font-extrabold">{{ __('Activity log') }}</h1>
<p class="mb-4 text-sm text-slate-500">{{ __('Every action is recorded here and cannot be changed.') }}</p>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('On') }}</th><th>{{ __('Before') }}</th><th>{{ __('After') }}</th></tr></thead>
        <tbody>
        @foreach ($logs as $log)
            <tr>
                <td class="whitespace-nowrap text-xs">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                <td>{{ $log->user?->name ?? __('System') }}</td>
                <td class="font-mono text-xs">{{ $log->action }}</td>
                <td class="text-xs">{{ $log->subject_type }} #{{ $log->subject_id }}</td>
                <td class="max-w-xs break-all font-mono text-[11px] text-slate-500" dir="ltr">{{ $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '' }}</td>
                <td class="max-w-xs break-all font-mono text-[11px]" dir="ltr">{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
