@extends('layouts.app')
@section('title', __('Settings'))
@section('content')
<h1 class="mb-4 text-2xl font-extrabold">{{ __('Settings') }}</h1>
<form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">@csrf @method('PUT')
    <div class="card grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
        <h2 class="font-extrabold sm:col-span-2 lg:col-span-3">{{ __('Company') }}</h2>
        <div><label class="label">{{ __('Company name') }}</label><input name="company_name" class="input" value="{{ $s['company_name'] }}" required></div>
        <div><label class="label">{{ __('Main color') }}</label><input type="color" name="company_color" class="h-10 w-20 rounded" value="{{ $s['company_color'] }}"></div>
        <div><label class="label">{{ __('Default language') }}</label>
            <select name="default_language" class="input">@foreach (['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'] as $k => $v)<option value="{{ $k }}" @selected($s['default_language'] === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Currency code') }}</label><input name="currency" class="input" value="{{ $s['currency'] }}" required></div>
        <div><label class="label">{{ __('Currency word in messages') }}</label><input name="currency_label" class="input" value="{{ $s['currency_label'] }}"></div>
        <div><label class="label">{{ __('Default country (2 letters)') }}</label><input name="default_country" class="input" maxlength="2" value="{{ $s['default_country'] }}" required></div>
        <div><label class="label">{{ __('Delivery time shown to customers') }}</label><input name="delivery_eta" class="input" value="{{ $s['delivery_eta'] }}"></div>
    </div>

    <div class="card grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
        <h2 class="font-extrabold sm:col-span-2 lg:col-span-3">{{ __('Confirmation queue') }}</h2>
        <div><label class="label">{{ __('Order of the queue') }}</label>
            <select name="queue_sort" class="input"><option value="oldest" @selected($s['queue_sort'] === 'oldest')>{{ __('Oldest first') }}</option><option value="newest" @selected($s['queue_sort'] === 'newest')>{{ __('Newest first') }}</option></select></div>
        <div><label class="label">{{ __('How orders are shared') }}</label>
            <select name="assignment_mode" class="input"><option value="round_robin" @selected($s['assignment_mode'] === 'round_robin')>{{ __('In turn between online agents') }}</option><option value="manual" @selected($s['assignment_mode'] === 'manual')>{{ __('Agents pick orders themselves') }}</option></select></div>
        <div><label class="label">{{ __('Maximum call attempts') }}</label><input type="number" min="1" max="20" name="max_attempts" class="input" value="{{ $s['max_attempts'] }}"></div>
        <div><label class="label">{{ __('Lock an open order for (minutes)') }}</label><input type="number" min="1" name="lock_minutes" class="input" value="{{ $s['lock_minutes'] }}"></div>
        <div><label class="label">{{ __('Check for new orders every (seconds)') }}</label><input type="number" min="5" name="poll_seconds" class="input" value="{{ $s['poll_seconds'] }}"></div>
        <div><label class="label">{{ __('Cancel reasons (one per line)') }}</label><textarea name="cancel_reasons" rows="4" class="input" dir="ltr">{{ implode("\n", (array) $s['cancel_reasons']) }}</textarea></div>
    </div>

    <div class="card grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
        <h2 class="font-extrabold sm:col-span-2 lg:col-span-3">{{ __('Fake and duplicate orders') }}</h2>
        <label class="flex items-start gap-2 text-sm sm:col-span-2 lg:col-span-3"><input type="checkbox" name="fake_require_tracking" value="1" @checked($s['fake_require_tracking']) class="mt-1">
            <span><b>{{ __('Send orders without UTM or click ID to the fake list') }}</b><br><span class="text-slate-500">{{ __('Only for orders coming from the API. Manual orders are never affected.') }}</span></span></label>
        <div><label class="label">{{ __('Duplicate window (hours)') }}</label><input type="number" min="0" name="duplicate_window_hours" class="input" value="{{ $s['duplicate_window_hours'] }}"></div>
        <div><label class="label">{{ __('When a duplicate arrives') }}</label>
            <select name="duplicate_action" class="input"><option value="flag" @selected($s['duplicate_action'] === 'flag')>{{ __('Flag it as duplicate') }}</option><option value="merge" @selected($s['duplicate_action'] === 'merge')>{{ __('Merge: flag it and add a note on the first order') }}</option></select></div>
        <div><label class="label">{{ __('Blacklist after this many refusals') }}</label><input type="number" min="1" name="blacklist_threshold" class="input" value="{{ $s['blacklist_threshold'] }}"></div>
    </div>

    <div class="card p-5">
        <h2 class="mb-2 font-extrabold">{{ __('Default WhatsApp message') }}</h2>
        <textarea name="whatsapp_default" rows="6" class="input" required>{{ $defaultTemplate }}</textarea>
        <p class="mt-1 text-xs text-slate-500" dir="ltr">{{ implode(' ', \App\Services\WhatsappMessage::VARIABLES) }}</p>
    </div>
    <button class="btn btn-primary">{{ __('Save settings') }}</button>
</form>

<form method="POST" action="{{ route('admin.settings.statuses') }}" class="card mt-6 overflow-x-auto p-5">@csrf @method('PUT')
    <h2 class="mb-3 font-extrabold">{{ __('Order statuses: names and colors') }}</h2>
    <table class="table">
        <thead><tr><th>{{ __('Code') }}</th><th>English</th><th>Français</th><th>العربية</th><th>{{ __('Color') }}</th></tr></thead>
        <tbody>
        @foreach ($statuses as $st)
            <tr>
                <td class="font-mono text-xs">{{ $st->key }}</td>
                <td><input name="statuses[{{ $st->id }}][label_en]" class="input" value="{{ $st->label_en }}"></td>
                <td><input name="statuses[{{ $st->id }}][label_fr]" class="input" value="{{ $st->label_fr }}"></td>
                <td><input name="statuses[{{ $st->id }}][label_ar]" class="input" dir="rtl" value="{{ $st->label_ar }}"></td>
                <td><input type="color" name="statuses[{{ $st->id }}][color]" class="h-9 w-14 rounded" value="{{ $st->color }}"></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <button class="btn btn-primary mt-3">{{ __('Save statuses') }}</button>
</form>
@endsection
