@extends('layouts.app')
@section('title', __('Users'))
@section('content')
<h1 class="mb-4 text-2xl font-extrabold">{{ __('Users') }}</h1>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        @foreach ($users as $u)
            <details class="card p-4">
                <summary class="flex cursor-pointer items-center justify-between gap-2">
                    <span><span class="me-1 inline-block h-2 w-2 rounded-full {{ $u->isOnline() ? 'bg-green-500' : 'bg-slate-300' }}"></span><b>{{ $u->name }}</b> <span class="text-sm text-slate-500" dir="ltr">{{ $u->email }}</span></span>
                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-bold">{{ __('role.'.$u->role) }}</span>
                    @unless ($u->is_active)<span class="text-xs font-bold text-red-600">{{ __('Disabled') }}</span>@endunless
                </summary>
                @if (! $u->isOwner() || auth()->user()->isOwner())
                <form method="POST" action="{{ route('admin.users.update', $u) }}" class="mt-3 grid gap-2 sm:grid-cols-2">@csrf @method('PUT')
                    <input name="name" class="input" value="{{ $u->name }}" required>
                    <input name="email" type="email" class="input" dir="ltr" value="{{ $u->email }}" required>
                    <input name="phone" class="input" dir="ltr" value="{{ $u->phone }}" placeholder="{{ __('Phone') }}">
                    <select name="role" class="input">@foreach ($roles as $r)<option value="{{ $r }}" @selected($u->role === $r)>{{ __('role.'.$r) }}</option>@endforeach</select>
                    <input name="password" type="password" class="input" placeholder="{{ __('New password (leave empty to keep)') }}" autocomplete="new-password">
                    <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" name="is_active" value="1" @checked($u->is_active)> {{ __('Active') }}</label>
                    <button class="btn btn-light sm:col-span-2">{{ __('Save') }}</button>
                </form>
                @endif
                @if (auth()->user()->isOwner() && $u->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="mt-2" onsubmit="return confirm('{{ __('Delete this user?') }}')">@csrf @method('DELETE')
                        <button class="text-sm font-bold text-red-600">{{ __('Delete user') }}</button>
                    </form>
                @endif
            </details>
        @endforeach
    </div>
    <form method="POST" action="{{ route('admin.users.store') }}" class="card h-fit space-y-3 p-4">@csrf
        <h2 class="font-extrabold">{{ __('Add a user') }}</h2>
        <input name="name" class="input" placeholder="{{ __('Name') }}" required value="{{ old('name') }}">
        <input name="email" type="email" class="input" dir="ltr" placeholder="{{ __('Email') }}" required value="{{ old('email') }}">
        <input name="phone" class="input" dir="ltr" placeholder="{{ __('Phone') }}" value="{{ old('phone') }}">
        <select name="role" class="input">@foreach ($roles as $r)<option value="{{ $r }}" @selected($r === 'agent')>{{ __('role.'.$r) }}</option>@endforeach</select>
        <input name="password" type="password" class="input" placeholder="{{ __('Password (8+ characters)') }}" required autocomplete="new-password">
        <button class="btn btn-primary w-full">{{ __('Create user') }}</button>
    </form>
</div>
@endsection
