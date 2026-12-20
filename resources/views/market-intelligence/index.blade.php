@php
    $agenda = collect($events)->values();
    $days = $agenda->groupBy(fn ($event) => $event['starts_at']->toDateString(), preserveKeys: true);
    $currencies = $agenda->pluck('currency')->reject(fn ($code) => ! $code || $code === '—')->unique()->sort();
    $highImpact = $agenda->where('impact', 'high');
    $spotlight = $highImpact->first(fn ($event) => $event['starts_at'] >= $updatedAt);
    $nextEvent = $agenda->first(fn ($event) => $event['starts_at'] >= $updatedAt);
    $initialDay = ($days->has($updatedAt->toDateString()) ? $updatedAt->toDateString() : ($nextEvent ? $nextEvent['starts_at']->toDateString() : 'all'));
    $zoneLabel = $updatedAt->format('T');
    $filterRows = $agenda->map(fn ($event) => [
        'day' => $event['starts_at']->toDateString(), 'impact' => $event['impact'], 'currency' => $event['currency'],
        'text' => mb_strtolower($event['title'].' '.$event['currency']),
    ]);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div><h1>Market Intelligence</h1><p class="mt-1">Acuan emas, kalender ekonomi, dan berita untuk persiapan sesi trading.</p></div>
            <p class="flex items-center gap-2 text-sm text-slate-600"><x-icon name="calendar" class="h-4 w-4" />{{ $updatedAt->locale('id')->translatedFormat('l, j F Y') }}</p>
        </div>
    </x-slot>

    <div class="mi-desk space-y-5">
        <section class="overflow-hidden rounded-2xl bg-slate-900 text-white" aria-labelledby="mi-focus">
            <div class="mi-briefing flex flex-wrap items-center justify-between gap-5 px-5 py-5 sm:px-7">
                <div class="min-w-0 flex-1 basis-64">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-teal-300"><x-icon name="activity" class="h-4 w-4" />Fokus minggu ini</p>
                    <h2 id="mi-focus" class="mt-2 break-words text-xl font-bold tracking-tight sm:text-2xl">{{ $spotlight['title'] ?? ($calendarAvailable ? 'Tidak ada rilis berdampak tinggi yang akan datang' : 'Menunggu jadwal ekonomi') }}</h2>
                    <p class="mt-1 text-sm text-slate-300">{{ $spotlight ? 'Rilis berdampak tinggi berikutnya' : ($calendarAvailable ? 'Lihat jadwal yang tersedia di kalender.' : 'Jadwal akan tampil saat sumber kalender tersedia.') }}</p>
                </div>
                @if ($spotlight)
                    <div class="border-l-2 border-teal-500 pl-4">
                        <p class="text-xs font-semibold text-slate-300">{{ $spotlight['currency'] }} · {{ $spotlight['starts_at']->locale('id')->translatedFormat('D, j M') }}</p>
                        <time datetime="{{ $spotlight['starts_at']->toIso8601String() }}" class="mt-0.5 block font-mono text-2xl font-semibold tabular-nums">{{ $spotlight['starts_at']->format('H:i') }} <span class="font-sans text-xs font-medium text-slate-300">{{ $zoneLabel }}</span></time>
                    </div>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1 border-t border-slate-700 px-5 py-2.5 text-xs text-slate-300 sm:px-7">
                <span><b class="text-white">{{ $calendarAvailable ? $agenda->count() : '—' }}</b> agenda minggu ini</span>
                <span><b class="text-white">{{ $calendarAvailable ? $highImpact->count() : '—' }}</b> berdampak tinggi minggu ini</span>
                <span><b class="text-white">{{ $newsAvailable ? count($newsItems) : '—' }}</b> berita</span>
            </div>
        </section>

        <nav aria-label="Bagian Market Intelligence" class="mi-jump flex gap-2">
            <a href="#economic-calendar-title" class="ui-button ui-button--secondary"><x-icon name="calendar" class="h-4 w-4" />Kalender</a>
            <a href="#market-news-title" class="ui-button ui-button--secondary"><x-icon name="news" class="h-4 w-4" />Berita pasar</a>
        </nav>
        @include('market-intelligence.gold')
        <div class="mi-columns grid items-start gap-5">
            @include('market-intelligence.calendar')
            @include('market-intelligence.news')
        </div>
        <p class="text-xs leading-5 text-slate-600">Data berasal dari sumber publik. Verifikasi jadwal dan informasi penting ke sumber asli sebelum mengambil keputusan trading.</p>
    </div>
</x-app-layout>
