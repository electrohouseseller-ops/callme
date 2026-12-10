@extends('layouts.app')
@section('title', __('Queue'))
@section('content')
<div x-data="queuePage({{ (int) $orders->max('id') }}, {{ $orders->count() }})" x-init="start()">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="flex items-center gap-2 text-2xl font-extrabold">
            {{ __('Queue') }}
            <span class="rounded-full bg-indigo-600 px-2.5 py-0.5 text-sm text-white" x-text="count">{{ $orders->count() }}</span>
            <span x-show="fresh > 0" x-cloak class="animate-pulse rounded-full bg-red-500 px-2.5 py-0.5 text-sm text-white" x-text="'+' + fresh + ' {{ __('new') }}'"></span>
        </h1>
        <div class="flex gap-2">
            <button type="button" class="btn btn-light" @click="sound = !sound" x-text="sound ? '🔔' : '🔕'" title="{{ __('Sound') }}"></button>
            <a href="{{ route('queue.next') }}" class="btn btn-primary py-3">{{ __('Start next order') }} ▶</a>
        </div>
    </div>
    <div id="cards" class="grid gap-3 md:grid-cols-2 xl:grid-cols-3" x-ref="cards">
        @include('queue._cards')
    </div>
</div>
<script>
function queuePage(maxId, count) {
    return {
        maxId, count, fresh: 0, sound: localStorage.getItem('cm_sound') !== '0',
        start() {
            this.$watch('sound', v => localStorage.setItem('cm_sound', v ? '1' : '0'));
            setInterval(() => this.poll(), {{ $pollSeconds }} * 1000);
        },
        async poll() {
            try {
                const r = await fetch('{{ route('queue.feed') }}', { headers: { 'Accept': 'application/json' } });
                if (!r.ok) return;
                const d = await r.json();
                if (d.max_id > this.maxId) {
                    this.fresh += Math.max(1, d.count - this.count);
                    if (this.sound) window.callmeBeep();
                    document.title = '(' + this.fresh + ') ' + document.title.replace(/^\(\d+\) /, '');
                }
                this.maxId = Math.max(this.maxId, d.max_id);
                this.count = d.count;
                this.$refs.cards.innerHTML = d.html;
            } catch (e) {}
        },
    };
}
</script>
@endsection
