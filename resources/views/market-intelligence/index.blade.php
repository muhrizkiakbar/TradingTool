@php
    $eventPayload = collect($events)->map(fn ($event) => [
        'impact' => $event['impact'],
        'currency' => $event['currency'],
        'search' => mb_strtolower($event['title'].' '.$event['currency']),
    ])->values();
    $currencies = collect($events)->pluck('currency')->filter(fn ($currency) => $currency !== '—')->unique()->sort()->values();
    $groupedEvents = collect($events)->groupBy(fn ($event) => $event['starts_at']->toDateString());
    $highImpactCount = collect($events)->where('impact', 'high')->count();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Market Intelligence</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Pantau katalis ekonomi dan berita pasar sebelum menyusun rencana entry.</p>
            </div>
            <div class="flex items-center gap-2 text-xs font-medium text-slate-500">
                <span class="h-2 w-2 rounded-full {{ $calendarAvailable || $newsAvailable ? 'bg-teal-500' : 'bg-amber-500' }}" aria-hidden="true"></span>
                Diperbarui {{ $updatedAt->format('H:i') }} WITA
            </div>
        </div>
    </x-slot>

    <div
        x-data="{
            impact: 'all',
            currency: 'all',
            search: '',
            events: @js($eventPayload),
            matches(event) {
                const query = this.search.trim().toLocaleLowerCase('id');
                return (this.impact === 'all' || event.impact === this.impact)
                    && (this.currency === 'all' || event.currency === this.currency)
                    && (!query || event.search.includes(query));
            },
            get matchCount() { return this.events.filter(event => this.matches(event)).length },
            reset() { this.impact = 'all'; this.currency = 'all'; this.search = ''; }
        }"
        class="space-y-6"
    >
        <section aria-label="Ringkasan market intelligence" class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500">Agenda minggu ini</p>
                <div class="mt-3 flex items-end justify-between gap-3"><strong class="text-3xl font-extrabold tabular-nums text-slate-950">{{ count($events) }}</strong><x-icon name="calendar" class="h-6 w-6 text-teal-600" /></div>
                <p class="mt-2 text-sm text-slate-500">Event ekonomi terjadwal</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500">High impact</p>
                <div class="mt-3 flex items-end justify-between gap-3"><strong class="text-3xl font-extrabold tabular-nums text-rose-600">{{ $highImpactCount }}</strong><x-icon name="activity" class="h-6 w-6 text-rose-500" /></div>
                <p class="mt-2 text-sm text-slate-500">Perlu perhatian ekstra</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500">Berita terbaru</p>
                <div class="mt-3 flex items-end justify-between gap-3"><strong class="text-3xl font-extrabold tabular-nums text-slate-950">{{ count($newsItems) }}</strong><x-icon name="news" class="h-6 w-6 text-indigo-600" /></div>
                <p class="mt-2 text-sm text-slate-500">Dari sumber market publik</p>
            </div>
        </section>

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.45fr)_minmax(340px,0.75fr)]">
            <section aria-labelledby="economic-calendar-title" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 p-5 sm:p-6">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-teal-700">Economic calendar</p>
                            <h2 id="economic-calendar-title" class="mt-1 text-xl font-bold text-slate-950">Katalis ekonomi</h2>
                            <p class="mt-1 text-sm text-slate-500">Waktu telah dikonversi ke WITA (UTC+8).</p>
                        </div>
                        <p class="text-sm font-semibold text-slate-600"><span x-text="matchCount">{{ count($events) }}</span> event ditampilkan</p>
                    </div>

                    <div class="mt-5 grid gap-3 md:grid-cols-[minmax(190px,1fr)_150px_150px_auto]">
                        <label class="relative block">
                            <span class="sr-only">Cari event atau mata uang</span>
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input x-model.debounce.150ms="search" type="search" placeholder="Cari event atau currency" class="w-full rounded-xl border-slate-300 py-2.5 pl-9 pr-3 text-sm focus:border-teal-500 focus:ring-teal-500" />
                        </label>
                        <label>
                            <span class="sr-only">Filter impact</span>
                            <select x-model="impact" class="w-full rounded-xl border-slate-300 py-2.5 text-sm focus:border-teal-500 focus:ring-teal-500">
                                <option value="all">Semua impact</option>
                                <option value="high">High impact</option>
                                <option value="medium">Medium impact</option>
                                <option value="low">Low impact</option>
                            </select>
                        </label>
                        <label>
                            <span class="sr-only">Filter mata uang</span>
                            <select x-model="currency" class="w-full rounded-xl border-slate-300 py-2.5 text-sm focus:border-teal-500 focus:ring-teal-500">
                                <option value="all">Semua currency</option>
                                @foreach ($currencies as $currency)
                                    <option value="{{ $currency }}">{{ $currency }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="button" @click="reset()" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-300 px-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                            <x-icon name="refresh" class="h-4 w-4" /> Reset
                        </button>
                    </div>
                </div>

                @if ($events === [])
                    <div class="px-6 py-16 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500"><x-icon name="calendar" class="h-6 w-6" /></span>
                        <h3 class="mt-4 font-bold text-slate-900">Data kalender belum tersedia</h3>
                        <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-slate-500">Sumber kalender sedang tidak dapat diakses. Muat ulang halaman beberapa saat lagi.</p>
                    </div>
                @else
                    <div x-cloak x-show="matchCount === 0" class="px-6 py-12 text-center">
                        <p class="font-bold text-slate-900">Tidak ada event yang cocok</p>
                        <p class="mt-1 text-sm text-slate-500">Ubah pencarian atau reset filter.</p>
                    </div>
                    <div class="divide-y divide-slate-200">
                        @foreach ($groupedEvents as $date => $dayEvents)
                            <div>
                                <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-slate-50/95 px-5 py-3 backdrop-blur sm:px-6">
                                    <p class="text-sm font-bold text-slate-800">{{ $dayEvents->first()['starts_at']->locale('id')->translatedFormat('l, d M Y') }}</p>
                                    @if ($date === now($timezone)->toDateString())
                                        <span class="text-xs font-bold uppercase tracking-wider text-teal-700">Hari ini</span>
                                    @endif
                                </div>
                                <div class="divide-y divide-slate-100">
                                    @foreach ($dayEvents as $event)
                                        <article
                                            x-show="matches({ impact: @js($event['impact']), currency: @js($event['currency']), search: @js(mb_strtolower($event['title'].' '.$event['currency'])) })"
                                            class="grid gap-3 px-5 py-4 sm:grid-cols-[70px_58px_minmax(0,1fr)_150px] sm:items-center sm:px-6"
                                        >
                                            <time datetime="{{ $event['starts_at']->toIso8601String() }}" class="text-sm font-extrabold tabular-nums text-slate-950">{{ $event['starts_at']->format('H:i') }}</time>
                                            <span class="w-fit rounded-md bg-slate-100 px-2 py-1 text-xs font-extrabold text-slate-700">{{ $event['currency'] }}</span>
                                            <div class="min-w-0">
                                                <h3 class="text-sm font-bold leading-5 text-slate-900">{{ $event['title'] }}</h3>
                                                <p class="mt-1 text-xs font-semibold {{ $event['impact'] === 'high' ? 'text-rose-600' : ($event['impact'] === 'medium' ? 'text-amber-600' : 'text-slate-500') }}">{{ ucfirst($event['impact']) }} impact</p>
                                            </div>
                                            <dl class="grid grid-cols-2 gap-3 text-right text-xs">
                                                <div><dt class="text-slate-400">Forecast</dt><dd class="mt-1 font-bold text-slate-800">{{ $event['forecast'] ?? '—' }}</dd></div>
                                                <div><dt class="text-slate-400">Previous</dt><dd class="mt-1 font-bold text-slate-800">{{ $event['previous'] ?? '—' }}</dd></div>
                                            </dl>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section aria-labelledby="market-news-title" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm xl:sticky xl:top-6">
                <div class="border-b border-slate-200 p-5 sm:p-6">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-700">Market news</p>
                    <h2 id="market-news-title" class="mt-1 text-xl font-bold text-slate-950">Berita pasar</h2>
                    <p class="mt-1 text-sm text-slate-500">Headline lintas pasar untuk membangun konteks.</p>
                </div>

                @if ($newsItems === [])
                    <div class="px-6 py-16 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500"><x-icon name="news" class="h-6 w-6" /></span>
                        <h3 class="mt-4 font-bold text-slate-900">Berita belum tersedia</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-500">Feed berita sedang tidak dapat diakses. Coba muat ulang nanti.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($newsItems as $item)
                            <article class="group p-5 sm:p-6">
                                <div class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                                    <span class="text-indigo-700">{{ $item['source'] }}</span>
                                    @if ($item['published_at'])
                                        <span aria-hidden="true">·</span>
                                        <time datetime="{{ $item['published_at']->toIso8601String() }}">{{ $item['published_at']->diffForHumans(short: true) }}</time>
                                    @endif
                                </div>
                                <h3 class="mt-2 text-base font-bold leading-6 text-slate-900">
                                    <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" class="transition hover:text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">{{ $item['title'] }}</a>
                                </h3>
                                @if ($item['summary'] !== '')
                                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $item['summary'] }}</p>
                                @endif
                                <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-indigo-700 hover:text-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Baca sumber <x-icon name="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                                </a>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <p class="text-xs leading-5 text-slate-500">Data kalender dan berita berasal dari sumber publik pihak ketiga. Selalu verifikasi informasi penting sebelum mengambil keputusan trading.</p>
    </div>
</x-app-layout>
