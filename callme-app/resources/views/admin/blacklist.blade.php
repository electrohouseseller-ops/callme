@extends('layouts.app')
@section('title', __('Blacklist'))
@section('content')
<h1 class="mb-4 text-2xl font-extrabold">{{ __('Blacklist') }}</h1>
<p class="mb-4 text-sm text-slate-600">{{ __('Orders from these phones go straight to the fake list.') }}</p>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card overflow-x-auto lg:col-span-2">
        <table class="table">
            <thead><tr><th>{{ __('Phone') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Added by') }}</th><th>{{ __('Date') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($entries as $e)
                <tr><td class="font-mono" dir="ltr">{{ $e->phone }}</td><td>{{ $e->reason }}</td><td>{{ $e->addedBy?->name ?? __('System') }}</td><td class="text-xs">{{ $e->created_at->format('d/m/Y') }}</td>
                    <td><form method="POST" action="{{ route('admin.blacklist.destroy', $e) }}">@csrf @method('DELETE')<button class="text-xs font-bold text-red-600">{{ __('Remove') }}</button></form></td></tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-slate-500">{{ __('The blacklist is empty.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="space-y-4">
        <form method="POST" action="{{ route('admin.blacklist.store') }}" class="card space-y-3 p-4">@csrf
            <h2 class="font-extrabold">{{ __('Add a phone') }}</h2>
            <input name="phone" class="input" dir="ltr" placeholder="06…" required>
            <input name="reason" class="input" placeholder="{{ __('Reason') }}">
            <button class="btn btn-primary w-full">{{ __('Add') }}</button>
        </form>
        @if ($frequentRefusers->count())
        <div class="card p-4">
            <h2 class="mb-2 font-extrabold">{{ __('Customers who refused parcels') }}</h2>
            @foreach ($frequentRefusers as $c)
                <form method="POST" action="{{ route('admin.blacklist.store') }}" class="flex items-center justify-between py-1 text-sm">@csrf
                    <input type="hidden" name="phone" value="{{ $c->phone }}"><input type="hidden" name="reason" value="refused {{ $c->refused_count }}x">
                    <span dir="ltr" class="font-mono">{{ $c->phone }}</span><span>{{ $c->refused_count }}×</span><button class="text-xs font-bold text-red-600">{{ __('Block') }}</button>
                </form>
            @endforeach
        </div>
        @endif
    </div>
</div>
<div class="mt-3">{{ $entries->links() }}</div>
@endsection
