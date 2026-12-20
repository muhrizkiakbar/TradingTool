<section aria-labelledby="economic-calendar-title" class="workspace-panel-flush mi-calendar" x-data="marketCalendar(@js($filterRows), @js($initialDay))">
    <div class="px-4 pb-4 pt-5 sm:px-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="economic-calendar-title" tabindex="-1" class="text-xl font-bold tracking-tight">Kalender ekonomi</h2>
            <span class="rounded-md bg-teal-50 px-2 py-1 font-mono text-xs font-semibold text-teal-800">{{ $zoneLabel }} · UTC{{ $updatedAt->format('P') }}</span>
        </div>
        @if ($events)
            <div x-cloak>
                <div class="mi-days mt-4 flex flex-wrap gap-1.5" role="group" aria-label="Pilih hari agenda">
                    <button type="button" :aria-pressed="day === 'all'" @click="day = 'all'" class="mi-day">Semua hari</button>
                    @foreach ($days as $date => $dayEvents)
                        <button type="button" :aria-pressed="day === @js($date)" @click="day = @js($date)" class="mi-day" aria-label="{{ $dayEvents->first()['starts_at']->locale('id')->translatedFormat('l, j F') }}">{{ $dayEvents->first()['starts_at']->locale('id')->translatedFormat('D j') }}</button>
                    @endforeach
                </div>
                <div class="mi-filters mt-3 grid grid-cols-2 gap-2">
                    <label class="mi-search relative col-span-2"><span class="sr-only">Cari agenda atau mata uang</span><x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" /><input type="search" x-model="search" placeholder="Cari agenda, mis. CPI" class="form-input w-full pl-9" /></label>
                    <label><span class="sr-only">Filter dampak</span><select x-model="impact" class="form-input w-full pr-8"><option value="all">Dampak</option><option value="high">Tinggi</option><option value="medium">Sedang</option><option value="low">Rendah</option></select></label>
                    <label><span class="sr-only">Filter mata uang</span><select x-model="currency" class="form-input w-full pr-8"><option value="all">Mata uang</option>@foreach ($currencies as $currency)<option value="{{ $currency }}">{{ $currency }}</option>@endforeach</select></label>
                </div>
            </div>
        @endif
    </div>
    @if ($events)
        <div class="flex min-h-11 items-center justify-between gap-2 border-y border-slate-200 bg-slate-50 px-4 text-xs text-slate-600 sm:px-5">
            <p role="status"><strong x-text="visible.length">{{ count($events) }}</strong> agenda ditampilkan</p>
            <button x-cloak x-show="activeFilters" type="button" @click="reset()" class="min-h-11 font-semibold text-teal-800 underline underline-offset-2">Reset filter</button>
        </div>
        <div x-cloak x-show="!visible.length" class="px-5 py-10 text-center"><h3 class="font-bold">Tidak ada agenda yang cocok</h3><p class="mt-1 text-sm text-slate-600">Pilih hari lain atau reset filter untuk melihat semua agenda.</p></div>
        @foreach ($days as $date => $dayEvents)
            <div x-show="dayCounts[@js($date)]" class="mi-group">
                <h3 class="flex items-center gap-2 border-b border-teal-100 bg-teal-50 px-4 py-2.5 text-sm font-bold text-teal-900 sm:px-5">
                    {{ $dayEvents->first()['starts_at']->locale('id')->translatedFormat('l, j F') }}
                    @if ($date === $updatedAt->toDateString())<span class="rounded border border-teal-200 bg-white px-1.5 py-0.5 text-xs font-semibold">Hari ini</span>@endif
                </h3>
                <ul class="divide-y divide-slate-100">
                    @foreach ($dayEvents as $i => $event)
                        <li x-show="matches(rows[{{ $i }}])" class="mi-event grid items-baseline gap-x-3 gap-y-1 px-4 py-3 sm:px-5">
                            <time class="mi-time font-mono text-sm font-semibold" datetime="{{ $event['starts_at']->toIso8601String() }}">{{ $event['starts_at']->format('H:i') }}</time>
                            <div class="mi-release min-w-0"><h4 class="break-words text-sm font-bold leading-5">{{ $event['title'] }}</h4>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-xs"><span class="font-mono font-semibold text-slate-600">{{ $event['currency'] }}</span><span @class(['rounded px-1.5 py-0.5 font-semibold', 'bg-rose-50 text-rose-800' => $event['impact'] === 'high', 'bg-amber-50 text-amber-800' => $event['impact'] === 'medium', 'bg-slate-100 text-slate-600' => $event['impact'] === 'low'])>Dampak {{ ['high' => 'tinggi', 'medium' => 'sedang', 'low' => 'rendah'][$event['impact']] }}</span></div>
                            </div>
                            <dl class="mi-values flex gap-4 text-xs"><div><dt class="text-slate-600">Perkiraan</dt><dd class="font-mono font-semibold">{{ $event['forecast'] ?? '—' }}</dd></div><div><dt class="text-slate-600">Sebelumnya</dt><dd class="font-mono font-semibold">{{ $event['previous'] ?? '—' }}</dd></div></dl>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    @else
        <div class="border-t border-slate-200 px-5 py-10"><h3 class="font-bold">{{ $calendarAvailable ? 'Belum ada agenda minggu ini' : 'Data kalender belum tersedia' }}</h3><p class="mt-1 text-sm text-slate-600">{{ $calendarAvailable ? 'Sumber kalender belum mencantumkan jadwal.' : 'Coba muat ulang halaman beberapa saat lagi.' }}</p></div>
    @endif
</section>
