@extends('layouts.app')
@section('title', __('Products'))
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-2xl font-extrabold">{{ __('Products') }}</h1>
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">+ {{ __('New product') }}</a>
</div>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th></th><th>{{ __('Display name') }}</th><th>{{ __('Internal name') }}</th><th>SKU</th><th>{{ __('Offers') }}</th><th>{{ __('Unit cost') }}</th><th>{{ __('Priority') }}</th><th>{{ __('Active') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            <tr class="{{ $p->is_active ? '' : 'opacity-50' }}">
                <td><span class="inline-block h-6 w-2 rounded" style="background: {{ $p->color }}"></span></td>
                <td class="font-bold">{{ $p->display_name }}</td>
                <td>{{ $p->internal_name }}</td>
                <td class="font-mono">{{ $p->sku }}</td>
                <td>{{ $p->offers_count }}</td>
                <td dir="ltr">{{ $p->unit_cost }}</td>
                <td>{{ $p->priority }}</td>
                <td>{{ $p->is_active ? '✓' : '—' }}</td>
                <td><a class="font-bold text-indigo-700" href="{{ route('admin.products.edit', $p) }}">{{ __('Edit') }}</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="py-8 text-center text-slate-500">{{ __('No products yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
