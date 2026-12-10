@extends('layouts.app')
@section('title', __('Sign in'))
@section('content')
<div class="mx-auto mt-10 max-w-sm">
    <div class="mb-4 flex justify-center gap-2 text-sm font-bold">
        @foreach (['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'] as $code => $name)
            <a href="{{ route('locale', $code) }}" class="{{ app()->getLocale() === $code ? 'text-indigo-700 underline' : 'text-slate-500' }}">{{ $name }}</a>
        @endforeach
    </div>
    <div class="card p-6">
        <h1 class="mb-1 text-center text-2xl font-extrabold" style="color: var(--brand)">{{ \App\Models\Setting::get('company_name') }}</h1>
        <p class="mb-6 text-center text-sm text-slate-500">{{ __('Sign in to continue') }}</p>
        <form method="POST" action="{{ url('/login') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label" for="email">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input" dir="ltr">
            </div>
            <div>
                <label class="label" for="password">{{ __('Password') }}</label>
                <input id="password" name="password" type="password" required class="input" dir="ltr">
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}</label>
            <button class="btn btn-primary w-full py-3">{{ __('Sign in') }}</button>
        </form>
    </div>
</div>
@endsection
