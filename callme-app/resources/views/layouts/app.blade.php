@php
    $locale = app()->getLocale();
    $settings = \App\Models\Setting::allValues();
    $user = auth()->user();
    $nav = [];
    if ($user) {
        if ($user->isManager()) { $nav[] = ['home', __('Dashboard')]; }
        if ($user->hasRole('owner', 'admin', 'agent')) { $nav[] = ['queue', __('Queue')]; $nav[] = ['stats', __('Stats')]; }
        if ($user->hasRole('owner', 'admin', 'packer')) { $nav[] = ['packing', __('Packing')]; }
        if ($user->isManager()) {
            $nav[] = ['admin.orders.index', __('Orders')];
            $nav[] = ['admin.products.index', __('Products')];
            $nav[] = ['admin.stores.index', __('Stores')];
            $nav[] = ['admin.users.index', __('Users')];
            $nav[] = ['admin.blacklist.index', __('Blacklist')];
            $nav[] = ['admin.activity.index', __('Activity log')];
            $nav[] = ['admin.settings.edit', __('Settings')];
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', __('Dashboard')) · {{ $settings['company_name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>:root { --brand: {{ $settings['company_color'] }}; }</style>
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
@auth
<header class="sticky top-0 z-30 bg-white shadow-sm" x-data="{ open: false }">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3">
        <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-extrabold" style="color: var(--brand)">
            <span class="inline-block h-3 w-3 rounded-full" style="background: var(--brand)"></span>{{ $settings['company_name'] }}
        </a>
        <nav class="hidden flex-1 flex-wrap items-center gap-1 lg:flex">
            @foreach ($nav as [$route, $label])
                <a href="{{ route($route) }}" class="rounded-lg px-3 py-1.5 text-sm font-bold {{ request()->routeIs($route) || request()->routeIs(str_replace('.index', '.*', $route)) ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2">
            <div class="flex overflow-hidden rounded-lg ring-1 ring-slate-200 text-xs font-bold">
                @foreach (['ar' => 'ع', 'fr' => 'FR', 'en' => 'EN'] as $code => $short)
                    <a href="{{ route('locale', $code) }}" class="px-2 py-1 {{ $locale === $code ? 'bg-slate-800 text-white' : 'text-slate-600' }}">{{ $short }}</a>
                @endforeach
            </div>
            <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">@csrf
                <button class="text-sm font-bold text-slate-500 hover:text-red-600" title="{{ $user->email }}">{{ __('Log out') }}</button>
            </form>
            <button class="rounded-lg p-2 ring-1 ring-slate-200 lg:hidden" @click="open = !open" aria-label="{{ __('Menu') }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
    <nav x-show="open" x-cloak class="border-t border-slate-100 px-4 pb-3 lg:hidden">
        @foreach ($nav as [$route, $label])
            <a href="{{ route($route) }}" class="block rounded-lg px-3 py-2 font-bold text-slate-700 hover:bg-slate-100">{{ $label }}</a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="w-full rounded-lg px-3 py-2 text-start font-bold text-red-600">{{ __('Log out') }} ({{ $user->name }})</button>
        </form>
    </nav>
</header>
@endauth

<main class="mx-auto max-w-7xl px-3 py-4 sm:px-4 sm:py-6">
    @if (session('status'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-bold text-green-800 ring-1 ring-green-200">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    @yield('content')
</main>
</body>
</html>
