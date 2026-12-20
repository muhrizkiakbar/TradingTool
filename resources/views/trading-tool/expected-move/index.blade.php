<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold leading-tight text-gray-800">Market Maker Level</h1>
            <p class="mt-1 text-sm text-gray-500">Proyeksi rentang harga dari implied volatility tahunan untuk berbagai instrumen, dengan grid 12,5% hingga ±200%.</p>
        </div>
    </x-slot>

    <div x-data="expectedMove" class="workspace-page">
        <script type="application/json" id="em-bootstrap">@json($initialCalculatorData)</script>

        <datalist id="em-symbol-presets">
            @foreach ($initialCalculatorData['symbolPresets'] as $preset)
                <option value="{{ $preset }}"></option>
            @endforeach
        </datalist>

        <datalist id="em-session-presets">
            <option value="Asia"></option>
            <option value="London"></option>
            <option value="New York"></option>
            <option value="London–NY Overlap"></option>
            <option value="Rilis News"></option>
        </datalist>

        <div class="workspace-container space-y-6">
            @if (session('success'))
                <div class="form-status" role="status">
                    {{ session('success') }}
                </div>
            @endif

            <noscript>
                <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Aktifkan JavaScript untuk menghitung Market Maker Level dan menyalin level harga.</p>
            </noscript>

            <div class="calculator-status-bar">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-teal-700">Basis 365 hari</p>
                    <p class="mt-1 text-sm text-gray-600">Hasil berubah saat Anda mengisi parameter. Angka contoh bukan harga live.</p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-3">
                    <div class="rounded-xl border border-gray-200 bg-white px-4 py-2">
                        <p class="text-xs text-gray-500">Jam UTC · perangkat Anda</p>
                        <p x-text="utcClock" class="font-mono text-sm font-bold text-gray-800">--:--:-- UTC</p>
                    </div>
                    <a href="#saved-levels" class="ui-button ui-button--secondary">
                        <x-icon name="bookmark" class="h-4 w-4 text-teal-700" />
                        <span>Tersimpan (<span x-text="totalSavedCount">{{ $initialCalculatorData['totalSavedCount'] }}</span>)</span>
                    </a>
                    <button type="button" @click="resetSample(); notify('Contoh XAU/USD dimuat: Anchor 3785.665, GVZ 30.59%.')" class="ui-button ui-button--secondary">Muat contoh data</button>
                </div>
            </div>

            {{-- GOLD REFERENCE: GVZ & DAILY OPEN + DATE HISTORY FILTER --}}
            <section aria-labelledby="em-gold-history-heading" class="workspace-panel space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 id="em-gold-history-heading" class="text-lg font-bold text-slate-900">Acuan Emas: GVZ &amp; Daily Open XAU/USD</h2>
                        <p class="mt-1 text-sm text-slate-500">Riwayat GVZ (Cboe / Yahoo ^GVZ / import CSV) dan Daily Open OANDA:XAUUSD via TradingView dengan filter tanggal.</p>
                    </div>
                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label for="em-gold-date" class="block text-xs font-semibold text-slate-700">Filter tanggal</label>
                            <div class="mt-1 flex items-center gap-2">
                                <button type="button" @click="stepGoldDate(-1)" :disabled="loadingGoldHistory" aria-label="Tanggal sebelumnya" title="Tanggal sebelumnya" class="ui-icon-button">
                                    <x-icon name="arrow-left" class="h-4 w-4" />
                                </button>
                                <input
                                    id="em-gold-date"
                                    type="date"
                                    x-model="goldDate"
                                    :max="todayDate || null"
                                    @change="fetchGoldHistory()"
                                    class="form-input font-mono text-sm"
                                >
                                <button type="button" @click="stepGoldDate(1)" :disabled="loadingGoldHistory || (todayDate && goldDate >= todayDate)" aria-label="Tanggal berikutnya" title="Tanggal berikutnya" class="ui-icon-button">
                                    <x-icon name="arrow-right" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                        <button type="button" @click="resetGoldDateFilters()" :disabled="loadingGoldHistory" class="ui-button ui-button--secondary">
                            Terbaru
                        </button>
                        <button type="button" @click="openImportGvzModal()" class="ui-button ui-button--secondary">
                            <x-icon name="plus" class="h-4 w-4 text-teal-700" />
                            <span>Import CSV GVZ</span>
                        </button>
                        <button type="button" @click="goldHistoryOpen = !goldHistoryOpen" :aria-expanded="goldHistoryOpen" class="ui-button ui-button--secondary">
                            <x-icon name="calendar" class="h-4 w-4 text-teal-700" />
                            <span>Riwayat (<span x-text="goldHistory.total_records ?? 0"></span>)</span>
                        </button>
                    </div>
                </div>

                <p x-cloak x-show="gvzImportSuccess" x-text="gvzImportSuccess" role="status" class="form-status"></p>
                <p x-cloak x-show="goldHistoryError" x-text="goldHistoryError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"></p>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <article class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-900">GVZ <span class="font-medium text-slate-500">· Volatilitas emas</span></h3>
                            <div class="flex items-center gap-1.5">
                                <span x-cloak x-show="activeGoldGvz?.gvz_source === 'CSV'" class="rounded border border-teal-200 bg-teal-50 px-2 py-0.5 text-[11px] font-semibold text-teal-800">CSV</span>
                                <span x-cloak x-show="goldHistory.gvz_stale" class="rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Tersimpan</span>
                            </div>
                        </div>
                        <template x-if="activeGoldGvz">
                            <div>
                                <p class="font-mono text-2xl font-bold tabular-nums text-slate-900" x-text="activeGoldGvz.gvz_formatted + '%'"></p>
                                <p class="mt-1 text-xs text-slate-600">
                                    <span x-show="activeGoldGvz.isNearestFallback">Hari bursa terdekat sebelum tanggal dipilih: </span>
                                    <span x-show="!activeGoldGvz.isNearestFallback">Tanggal: </span>
                                    <strong x-text="activeGoldGvz.gvz_as_of_display || activeGoldGvz.date_display"></strong>
                                </p>
                            </div>
                        </template>
                        <template x-if="!activeGoldGvz">
                            <p class="text-sm text-slate-600">GVZ belum tersedia untuk tanggal ini.</p>
                        </template>
                        <div class="pt-1">
                            <button
                                type="button"
                                @click="activeGoldGvz && applyGoldToCalculator({ ivPercent: activeGoldGvz.gvz_raw, label: 'GVZ ' + activeGoldGvz.gvz_formatted + '%' })"
                                :disabled="!activeGoldGvz"
                                class="ui-button ui-button--secondary w-full text-xs"
                            >Pakai GVZ ke Kalkulator</button>
                        </div>
                    </article>

                    <article class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-900">Daily Open XAU/USD</h3>
                            <span x-cloak x-show="goldHistory.open_stale || goldHistory.open_history_stale" class="rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Tersimpan</span>
                        </div>
                        <template x-if="activeGoldOpen">
                            <div>
                                <p class="font-mono text-2xl font-bold tabular-nums text-slate-900">
                                    <span x-text="activeGoldOpen.daily_open_formatted"></span>
                                    <span class="font-sans text-xs font-medium text-slate-500">USD/oz</span>
                                </p>
                                <p class="mt-1 text-xs text-slate-600">
                                    Candle: <strong x-text="activeGoldOpen.open_at_display || activeGoldOpen.date_display"></strong>
                                </p>
                            </div>
                        </template>
                        <template x-if="!activeGoldOpen">
                            <p class="text-sm text-slate-600">Daily open OANDA:XAUUSD belum tersedia untuk tanggal ini (feed TradingView hanya menyertakan hingga 3 hari bursa terbaru).</p>
                        </template>
                        <div class="pt-1">
                            <button
                                type="button"
                                @click="activeGoldOpen && applyGoldToCalculator({ spot: activeGoldOpen.daily_open_raw, label: 'Daily Open ' + activeGoldOpen.daily_open_formatted })"
                                :disabled="!activeGoldOpen"
                                class="ui-button ui-button--secondary w-full text-xs"
                            >Pakai Daily Open ke Kalkulator</button>
                        </div>
                    </article>

                    <article class="flex flex-col justify-between rounded-2xl border border-teal-200 bg-teal-50/50 p-4 space-y-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Terapkan Setup XAU/USD</h3>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">
                                Tanggal aktif: <span class="font-mono font-semibold text-slate-900" x-text="goldHistory.selected_date || '—'"></span>
                            </p>
                            <p class="mt-2 text-xs leading-relaxed text-slate-600">
                                Mengisi simbol <span class="font-mono font-semibold">XAU/USD</span>, Anchor dari Daily Open, dan IV dari GVZ sekaligus.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="activeGoldGvz && activeGoldOpen && applyGoldToCalculator({ spot: activeGoldOpen.daily_open_raw, ivPercent: activeGoldGvz.gvz_raw, label: 'Daily Open & GVZ (' + (goldHistory.selected_date || 'Terbaru') + ')' })"
                            :disabled="!activeGoldGvz || !activeGoldOpen"
                            class="ui-button ui-button--primary w-full text-xs"
                        >Pakai Keduanya ke Kalkulator</button>
                    </article>
                </div>

                {{-- COLLAPSIBLE HISTORY TABLE WITH DATE RANGE FILTER --}}
                <div x-cloak x-show="goldHistoryOpen" class="space-y-4 border-t border-slate-100 pt-4">
                    <form @submit.prevent="fetchGoldHistory()" class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                        <div class="md:col-span-3">
                            <label for="em-gold-from" class="block text-xs font-semibold text-slate-700">Dari tanggal</label>
                            <input id="em-gold-from" type="date" x-model="goldFrom" class="form-input mt-1 w-full font-mono text-sm">
                        </div>
                        <div class="md:col-span-3">
                            <label for="em-gold-to" class="block text-xs font-semibold text-slate-700">Sampai tanggal</label>
                            <input id="em-gold-to" type="date" x-model="goldTo" class="form-input mt-1 w-full font-mono text-sm">
                        </div>
                        <div class="md:col-span-4">
                            <label for="em-gold-only-open" class="inline-flex min-h-11 w-full cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700">
                                <input id="em-gold-only-open" type="checkbox" x-model="goldOnlyOpen" @change="fetchGoldHistory()" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600">
                                <span>Hanya tanggal dengan Daily Open</span>
                            </label>
                        </div>
                        <div class="flex flex-wrap gap-2 md:col-span-2 md:justify-end">
                            <button type="submit" :disabled="loadingGoldHistory" class="ui-button ui-button--primary text-xs">Filter</button>
                            <button type="button" @click="resetGoldDateFilters()" :disabled="loadingGoldHistory" class="ui-button ui-button--secondary text-xs">Reset</button>
                        </div>
                    </form>

                    <div x-cloak x-show="loadingGoldHistory" class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center text-xs text-slate-600">
                        Memuat riwayat GVZ dan Daily Open...
                    </div>

                    <div x-cloak x-show="!loadingGoldHistory && (!goldHistory.records || goldHistory.records.length === 0)" class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-600">
                        Tidak ada riwayat pada rentang tanggal ini.
                    </div>

                    <div x-cloak x-show="!loadingGoldHistory && goldHistory.records && goldHistory.records.length > 0" class="overflow-hidden rounded-2xl border border-slate-200">
                        <div class="max-h-80 overflow-auto" tabindex="0" role="region" aria-label="Riwayat harian GVZ dan Daily Open XAU/USD">
                            <table class="w-full border-collapse text-left text-sm">
                                <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 text-xs text-slate-600">
                                    <tr>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Tanggal</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">GVZ (%)</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Daily Open XAU/USD</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Waktu Candle</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-right font-semibold">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <template x-for="row in goldHistory.records" :key="row.date">
                                        <tr :class="goldHistory.selected_date === row.date ? 'bg-teal-50/70' : 'hover:bg-slate-50'">
                                            <th scope="row" class="whitespace-nowrap px-4 py-2.5 font-mono text-xs font-semibold text-slate-900">
                                                <span x-text="row.date"></span>
                                                <span class="ml-1 font-sans font-normal text-slate-500" x-text="'(' + row.date_display + ')'"></span>
                                            </th>
                                            <td class="whitespace-nowrap px-4 py-2.5 font-mono text-sm font-bold text-slate-900">
                                                <span x-text="row.gvz_formatted ? row.gvz_formatted + '%' : '—'"></span>
                                                <span x-show="row.gvz_source === 'CSV'" class="ml-1.5 rounded border border-teal-200 bg-teal-50 px-1.5 py-0.5 font-sans text-[10px] font-semibold text-teal-800">CSV</span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2.5 font-mono text-sm font-bold text-slate-900" x-text="row.daily_open_formatted || '—'"></td>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-600" x-text="row.open_at_display || '—'"></td>
                                            <td class="whitespace-nowrap px-4 py-2 text-right">
                                                <div class="inline-flex gap-2">
                                                    <button type="button" @click="selectGoldDate(row.date)" class="ui-button ui-button--secondary min-h-11 px-3 py-1.5 text-xs">Pilih</button>
                                                    <button
                                                        type="button"
                                                        @click="applyGoldToCalculator({ spot: row.daily_open_raw, ivPercent: row.gvz_raw, label: row.date_display })"
                                                        :disabled="!row.gvz_raw && !row.daily_open_raw"
                                                        class="ui-button ui-button--primary min-h-11 px-3 py-1.5 text-xs"
                                                    >Pakai</button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <div class="calculator-layout expected-move-layout">
                <div class="min-w-0 space-y-6">
                    <section aria-labelledby="parameters-heading" class="workspace-panel">
                        <h2 id="parameters-heading" class="text-lg font-bold text-gray-900">Parameter Pasar</h2>
                        <p class="mt-1 text-sm text-gray-500">Pilih instrumen, lalu masukkan harga anchor dan implied volatility tahunan.</p>

                        <form @submit.prevent class="mt-5 space-y-5" novalidate>
                            <div>
                                <label for="em-symbol" class="block text-sm font-semibold text-gray-700">Instrumen / Simbol</label>
                                <input id="em-symbol" :value="symbol" @input="updateSymbol($event.target.value)" type="text" list="em-symbol-presets" maxlength="30" placeholder="XAU/USD" aria-describedby="em-symbol-help" class="mt-2 w-full rounded-xl border-gray-300 font-mono uppercase shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <div class="mt-2 flex flex-wrap gap-2" role="group" aria-label="Pilih cepat instrumen">
                                    <template x-for="preset in symbolPresets" :key="preset">
                                        <button type="button" @click="selectSymbolPreset(preset)" :aria-pressed="activeSymbol === preset" :class="activeSymbol === preset ? 'border-teal-700 bg-teal-50 text-teal-800' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50'" class="min-h-11 whitespace-nowrap rounded-lg border px-2.5 py-2 font-mono text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600" x-text="preset"></button>
                                    </template>
                                </div>
                                <p id="em-symbol-help" class="mt-2 text-xs leading-relaxed text-gray-500">Ketik simbol apa saja (XAU/USD, EUR/USD, EUR/JPY, BTC/USD, atau NAS100). Memilih preset akan menyesuaikan presisi desimal standarnya.</p>
                            </div>

                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label for="em-spot" class="block text-sm font-semibold text-gray-700">Harga Anchor / Daily Open (S)</label>
                                    <span x-text="activeSymbol" class="rounded border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600">XAU/USD</span>
                                </div>
                                <input id="em-spot" x-model="spot" type="number" inputmode="decimal" min="0" step="any" value="3785.665" required aria-describedby="em-spot-help em-spot-error" :aria-invalid="!!errors.spot" class="mt-2 w-full rounded-xl border-gray-300 font-mono shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <p id="em-spot-help" class="mt-2 text-xs leading-relaxed text-gray-500">Gunakan Daily Open atau Weekly Open sesuai feed broker. Masukkan desimal dengan titik, tanpa pemisah ribuan.</p>
                                <p id="em-spot-error" x-cloak x-show="errors.spot" x-text="errors.spot" class="mt-2 text-xs font-medium text-red-600"></p>
                            </div>

                            <div>
                                <label for="em-iv" class="block text-sm font-semibold text-gray-700">
                                    <span x-text="instrumentSpec.isGold ? 'Implied Volatility / CBOE:GVZ (%)' : 'Implied Volatility Tahunan (%)'">Implied Volatility / CBOE:GVZ (%)</span>
                                </label>
                                <div class="relative mt-2">
                                    <input id="em-iv" x-model="ivPercent" type="number" inputmode="decimal" min="0" step="any" value="30.59" required aria-describedby="em-iv-help em-iv-error" :aria-invalid="!!errors.ivPercent" class="w-full rounded-xl border-gray-300 pr-10 font-mono shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-gray-500">%</span>
                                </div>
                                <p id="em-iv-help" class="mt-2 text-xs leading-relaxed text-gray-500">Untuk XAU/USD, cek <code class="rounded bg-slate-100 px-1 text-indigo-700">CBOE:GVZ</code> di TradingView. Untuk forex, indeks, atau kripto, pakai IV tahunan opsi atau indeks volatilitas terkait (misal EVZ, VIX, DVOL). Nilai 15 berarti 15%, bukan 0,15.</p>
                                <p id="em-iv-error" x-cloak x-show="errors.ivPercent" x-text="errors.ivPercent" class="mt-2 text-xs font-medium text-red-600"></p>
                            </div>

                            <fieldset>
                                <legend class="text-sm font-semibold text-gray-700">Horizon Waktu (T)</legend>
                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <button type="button" @click="days = '1'" :aria-pressed="Number(days) === 1" :class="Number(days) === 1 ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" class="min-h-11 rounded-xl border px-3 py-3 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">Harian (1 hari)</button>
                                    <button type="button" @click="days = '5'" :aria-pressed="Number(days) === 5" :class="Number(days) === 5 ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" class="min-h-11 rounded-xl border px-3 py-3 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">Mingguan (5 hari)</button>
                                </div>
                                <label for="em-days" class="mt-3 block text-xs font-medium text-gray-600">Custom jumlah hari (1–365)</label>
                                <input id="em-days" x-model="days" type="number" inputmode="numeric" min="1" max="365" step="1" value="1" required aria-describedby="em-days-help em-days-error" :aria-invalid="!!errors.days" class="mt-1 w-full rounded-xl border-gray-300 font-mono shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <p id="em-days-help" class="mt-2 text-xs leading-relaxed text-gray-500">Preset mingguan memakai T = 5, mengikuti contoh. Untuk 7 hari kalender, isi 7. Penyebut rumus tetap 365.</p>
                                <p id="em-days-error" x-cloak x-show="errors.days" x-text="errors.days" class="mt-2 text-xs font-medium text-red-600"></p>
                            </fieldset>

                            <fieldset class="border-t border-gray-100 pt-4">
                                <legend class="text-xs font-medium text-gray-600">Presisi Desimal Harga</legend>
                                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                    <template x-for="d in [2, 3, 4, 5]" :key="d">
                                        <button type="button" @click="decimals = d" :aria-pressed="decimals === d" :class="decimals === d ? 'border-teal-300 bg-teal-50 text-teal-800' : 'border-gray-200 text-gray-600 hover:bg-gray-50'" class="min-h-11 rounded-lg border px-2.5 py-2 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600" x-text="d + ' Desimal'"></button>
                                    </template>
                                </div>
                            </fieldset>
                        </form>
                    </section>

                    <section aria-labelledby="summary-heading" class="workspace-panel">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 id="summary-heading" class="text-lg font-bold text-gray-900">Ringkasan Volatilitas</h2>
                            <span x-text="regime.label" :class="{ 'bg-sky-50 text-sky-700': regime.key === 'low', 'bg-emerald-50 text-emerald-700': regime.key === 'normal', 'bg-rose-50 text-rose-700': regime.key === 'high', 'bg-gray-100 text-gray-600': regime.key === 'invalid' }" class="rounded-lg px-2 py-1 text-xs font-semibold"></span>
                        </div>
                        <p x-text="result ? '√(' + days + '/365) = ' + result.timeFactor.toFixed(5) : 'Lengkapi parameter yang valid.'" class="mt-2 font-mono text-xs text-gray-500"></p>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-1" aria-live="polite" aria-atomic="true">
                            <div class="min-w-0 rounded-2xl border border-indigo-100 bg-indigo-50 p-4">
                                <h3 class="text-xs font-semibold text-indigo-700">Market Maker Level (1σ)</h3>
                                <p id="em-result-move" x-text="result ? '±' + formatPrice(result.expectedMove) : '—'" class="mt-2 break-words font-mono text-2xl font-bold text-gray-900">—</p>
                                <p x-text="result ? formatPrice(result.expectedMove / instrumentSpec.pipSize, 1) + ' ' + instrumentSpec.unitPlural + '*' : 'Menunggu input valid'" class="mt-1 text-xs text-gray-600"></p>
                            </div>
                            <div class="min-w-0 rounded-2xl border border-sky-100 bg-sky-50 p-4">
                                <h3 class="text-xs font-semibold text-sky-700">1 Interval (12,5%)</h3>
                                <p id="em-result-interval" x-text="result ? formatPrice(result.interval) : '—'" class="mt-2 break-words font-mono text-2xl font-bold text-gray-900">—</p>
                                <p x-text="result ? formatPrice(result.interval / instrumentSpec.pipSize, 1) + ' ' + instrumentSpec.unitPlural + '* per tingkat' : 'Menunggu input valid'" class="mt-1 text-xs text-gray-600"></p>
                            </div>
                        </div>

                        <dl class="mt-4 divide-y divide-gray-100 rounded-2xl border border-gray-100 px-4 text-xs">
                            <div class="flex flex-wrap justify-between gap-2 py-3"><dt class="font-semibold text-rose-700">Upper Extreme (+2σ / +200%)</dt><dd id="em-upper-2" x-text="result ? formatPrice(result.upper2) : '—'" class="font-mono font-bold text-gray-900"></dd></div>
                            <div class="flex flex-wrap justify-between gap-2 py-3"><dt class="font-semibold text-indigo-700">Upper Expected (+1σ / +100%)</dt><dd id="em-upper-1" x-text="result ? formatPrice(result.upper1) : '—'" class="font-mono font-bold text-gray-900"></dd></div>
                            <div class="flex flex-wrap justify-between gap-2 py-3"><dt class="font-semibold text-emerald-700">Lower Expected (−1σ / −100%)</dt><dd id="em-lower-1" x-text="result ? formatPrice(result.lower1) : '—'" class="font-mono font-bold text-gray-900"></dd></div>
                            <div class="flex flex-wrap justify-between gap-2 py-3"><dt class="font-semibold text-rose-700">Lower Extreme (−2σ / −200%)</dt><dd id="em-lower-2" x-text="result ? formatPrice(result.lower2) : '—'" class="font-mono font-bold text-gray-900"></dd></div>
                        </dl>

                        <p x-text="regime.hint" class="mt-4 rounded-xl border border-amber-100 bg-amber-50 p-4 text-xs leading-relaxed text-amber-900"></p>
                        <p x-cloak x-show="!result" class="mt-4 text-sm font-medium text-red-600" role="status">Hasil belum tersedia. Periksa input; nilai yang terlalu besar juga tidak dapat dihitung.</p>
                        <p x-cloak x-show="result && result.lower2 < 0" class="mt-4 text-xs leading-relaxed text-amber-800">Model linear menghasilkan level negatif pada parameter ini. Level tersebut tidak dapat digunakan sebagai harga <span x-text="activeSymbol"></span>.</p>
                        <p x-text="'*Konvensi ' + activeSymbol + ': ' + instrumentSpec.pipNote + '. Definisi pip atau poin dapat berbeda antar broker.'" class="mt-3 text-xs leading-relaxed text-gray-500"></p>

                        <div class="mt-5 flex flex-wrap gap-2">
                            <button type="button" @click="copyAll()" :disabled="!result" class="ui-button ui-button--secondary">Salin semua level (teks)</button>
                            <button type="button" @click="copyAll('csv')" :disabled="!result" class="ui-button ui-button--secondary">Salin daftar angka</button>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">Yang disalin hanya level yang sedang ditampilkan, tanpa pemisah ribuan.</p>
                    </section>

                    <section aria-labelledby="formula-heading" class="workspace-panel">
                        <h2 id="formula-heading" class="text-base font-bold text-gray-900">Rumus & Asumsi Model</h2>
                        <p class="mt-3 rounded-xl bg-slate-50 p-3 font-mono text-sm leading-relaxed text-indigo-800">EM = S × (IV / 100) × √(T / 365)</p>
                        <p class="mt-3 text-xs leading-relaxed text-gray-600">Harga level = S + (Grid % / 100) × EM. Interval 12,5% = EM × 0,125. Perhitungan memakai presisi penuh; pembulatan hanya untuk tampilan dan salinan.</p>
                        <p class="mt-3 text-xs leading-relaxed text-gray-500">Implied volatility tahunan menjadi proksi pergerakan instrumen, seperti CBOE:GVZ untuk XAU/USD atau IV pasar opsi untuk forex, indeks, dan kripto. Dalam asumsi distribusi normal, rentang ±1σ mencakup sekitar 68,3% dan ±2σ sekitar 95,4% hasil model, bukan probabilitas aktual yang dijamin. ±2σ bukan batas maksimum pergerakan. Bukan rekomendasi transaksi.</p>
                    </section>
                </div>

                <section aria-labelledby="grid-heading" class="workspace-panel-flush">
                    <div class="space-y-4 border-b border-gray-100 p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 id="grid-heading" class="text-lg font-bold text-gray-900">Peta Grid Key Level</h2>
                                <p id="em-grid-help" class="mt-1 text-xs leading-relaxed text-gray-500">Interval 12,5%. Klik baris atau Salin untuk menyalin harga. Geser tabel untuk melihat semua kolom.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span x-text="levels.length + ' level'" class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-gray-600"></span>
                                <button type="button" @click="openSaveModal()" :disabled="!result" class="ui-button ui-button--primary">
                                    <x-icon name="bookmark" class="h-4 w-4" />
                                    <span>Simpan Level</span>
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                            <label for="em-extremes" class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-xs font-medium text-gray-700">
                                <input id="em-extremes" x-model="showExtremes" type="checkbox" checked class="h-4 w-4 rounded border-gray-300 text-teal-700 focus:ring-teal-600">
                                Tampilkan ekstensi (±112,5% – ±200%)
                            </label>
                            <label for="em-record-before-save" class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-xs font-medium text-gray-700">
                                <input id="em-record-before-save" x-model="recordBeforeSave" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-teal-700 focus:ring-teal-600">
                                Catat perilaku tiap level sebelum simpan
                            </label>
                            <span x-cloak x-show="recordedDraftCount > 0" class="inline-flex items-center gap-2 rounded-lg border border-teal-200 bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-800">
                                <span x-text="recordedDraftCount + ' level punya catatan perilaku'"></span>
                                <button type="button" @click="clearDraftBehaviors()" class="underline hover:text-teal-950">Reset</button>
                            </span>
                        </div>
                    </div>

                    <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel grid level Market Maker Level" aria-describedby="em-grid-help">
                        <table class="w-full border-collapse text-left text-sm">
                            <caption class="sr-only">Level harga <span x-text="activeSymbol"></span> dari persentase Market Maker Level, diurutkan dari atas ke bawah.</caption>
                            <thead class="border-b border-gray-200 bg-slate-50 text-xs text-gray-600">
                                <tr>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Grid %</th>
                                    <th scope="col" class="px-3 py-3 font-semibold">Deviasi</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Harga Level</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Fungsi / Zona Reaksi</th>
                                    <th scope="col" x-cloak x-show="recordBeforeSave" class="min-w-[20rem] px-4 py-3 font-semibold">Perilaku &amp; Catatan Level</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="em-levels" class="divide-y divide-gray-100">
                                <template x-for="level in levels" :key="level.pct">
                                    <tr @click="copyText(level.rawPrice, 'Harga ' + level.label)" :class="{ 'bg-amber-50 hover:bg-amber-100': level.tier === 'anchor', 'bg-indigo-50 hover:bg-indigo-100': level.tier === 'major', 'bg-sky-50 hover:bg-sky-100': level.tier === 'reaction', 'bg-rose-50 hover:bg-rose-100': level.tier === 'extreme', 'hover:bg-slate-50': level.tier === 'minor' }" class="cursor-pointer transition">
                                        <th scope="row" x-text="level.label" :class="{ 'text-amber-800': level.tier === 'anchor', 'text-indigo-700': level.tier === 'major', 'text-sky-700': level.tier === 'reaction', 'text-rose-700': level.tier === 'extreme', 'text-gray-600': level.tier === 'minor' }" class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold"></th>
                                        <td x-text="level.sigma" class="whitespace-nowrap px-3 py-3 font-mono text-xs text-gray-600"></td>
                                        <td x-text="formatPrice(level.price)" class="whitespace-nowrap px-4 py-3 font-mono font-bold text-gray-900"></td>
                                        <td x-text="level.description" class="min-w-[14rem] px-4 py-3 text-xs leading-relaxed text-gray-600"></td>
                                        <td x-cloak x-show="recordBeforeSave" @click.stop class="min-w-[20rem] cursor-default px-4 py-2.5">
                                            <div class="space-y-2">
                                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                    <div>
                                                        <label :for="'draft-status-' + level.pct" class="sr-only" x-text="'Perilaku level ' + level.label"></label>
                                                        <select
                                                            :id="'draft-status-' + level.pct"
                                                            :value="draftStatus(level.pct)"
                                                            @change="setDraftField(level.pct, 'behavior_status', $event.target.value)"
                                                            class="w-full rounded-lg border-gray-300 bg-white py-2 text-xs font-medium text-gray-800 focus:border-teal-600 focus:ring-teal-600"
                                                        >
                                                            <template x-for="(meta, statusKey) in behaviorStatuses" :key="statusKey">
                                                                <option :value="statusKey" :selected="draftStatus(level.pct) === statusKey" x-text="meta.label"></option>
                                                            </template>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label :for="'draft-session-' + level.pct" class="sr-only" x-text="'Sesi atau waktu untuk level ' + level.label"></label>
                                                        <input
                                                            :id="'draft-session-' + level.pct"
                                                            type="text"
                                                            list="em-session-presets"
                                                            maxlength="40"
                                                            placeholder="Sesi / jam (opsional)"
                                                            :value="draftSession(level.pct)"
                                                            @input="setDraftField(level.pct, 'touched_session', $event.target.value)"
                                                            class="w-full rounded-lg border-gray-300 bg-white py-2 text-xs text-gray-800 focus:border-teal-600 focus:ring-teal-600"
                                                        >
                                                    </div>
                                                </div>
                                                <div>
                                                    <label :for="'draft-note-' + level.pct" class="sr-only" x-text="'Catatan perilaku level ' + level.label"></label>
                                                    <input
                                                        :id="'draft-note-' + level.pct"
                                                        type="text"
                                                        maxlength="1000"
                                                        placeholder="Catatan perilaku harga di level ini..."
                                                        :value="draftNote(level.pct)"
                                                        @input="setDraftField(level.pct, 'behavior_note', $event.target.value)"
                                                        class="w-full rounded-lg border-gray-300 bg-white py-2 text-xs text-gray-800 focus:border-teal-600 focus:ring-teal-600"
                                                    >
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-2 text-right"><button type="button" @click.stop="copyText(level.rawPrice, 'Harga ' + level.label)" :aria-label="'Salin harga level ' + level.label" class="min-h-11 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-teal-300 hover:text-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Salin</button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <p x-cloak x-show="!result" class="p-8 text-center text-sm text-gray-500">Lengkapi parameter yang valid untuk menampilkan peta level.</p>
                    </div>

                    <div class="space-y-3 border-t border-gray-100 bg-slate-50 p-4 text-xs leading-relaxed text-gray-600">
                        <div class="flex flex-wrap gap-x-4 gap-y-2">
                            <span class="inline-flex items-center gap-2"><span aria-hidden="true" class="h-2.5 w-2.5 rounded-sm border border-amber-400 bg-amber-100"></span>Anchor (0%)</span>
                            <span class="inline-flex items-center gap-2"><span aria-hidden="true" class="h-2.5 w-2.5 rounded-sm border border-indigo-300 bg-indigo-100"></span>Utama (±50%, ±100%)</span>
                            <span class="inline-flex items-center gap-2"><span aria-hidden="true" class="h-2.5 w-2.5 rounded-sm border border-sky-300 bg-sky-100"></span>Reaksi (±62,5%, ±75%)</span>
                            <span class="inline-flex items-center gap-2"><span aria-hidden="true" class="h-2.5 w-2.5 rounded-sm border border-rose-300 bg-rose-100"></span>Ekstensi (&gt; ±100%)</span>
                        </div>
                        <p class="break-words">Rasio grid: 0, 0.125, 0.25, 0.375, 0.5, 0.625, 0.75, 0.875, 1. Zona referensi bukan sinyal beli atau jual otomatis.</p>
                    </div>
                </section>
            </div>

            {{-- SAVED SNAPSHOTS SECTION --}}
            <section id="saved-levels" aria-labelledby="saved-levels-heading" class="workspace-panel space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 id="saved-levels-heading" class="text-lg font-bold text-slate-900">Riwayat Level Tersimpan</h2>
                        <p class="mt-1 text-sm text-slate-500">Lihat level yang sudah disimpan dan catat perilaku harga pada tiap level kapan saja.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('trading-tool.expected-move.snapshots.index') }}" class="ui-button ui-button--secondary">
                            <span>Buka Arsip Lengkap</span>
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                    <div class="md:col-span-5">
                        <label for="em-saved-search" class="block text-xs font-semibold text-slate-700">Cari catatan atau level</label>
                        <div class="relative mt-1.5">
                            <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                <x-icon name="search" class="h-4 w-4" />
                            </span>
                            <input
                                id="em-saved-search"
                                x-model="searchQuery"
                                @input="queueSnapshotSearch()"
                                type="search"
                                placeholder="Cari judul, simbol, harga, atau catatan perilaku..."
                                class="w-full rounded-xl border-slate-300 pl-9 text-sm"
                            >
                        </div>
                    </div>

                    <div class="md:col-span-3">
                        <label for="em-saved-bias" class="block text-xs font-semibold text-slate-700">Bias pasar</label>
                        <select
                            id="em-saved-bias"
                            x-model="filterBias"
                            @change="fetchSavedSnapshots()"
                            class="mt-1.5 w-full rounded-xl border-slate-300 text-sm"
                        >
                            <option value="all">Semua bias</option>
                            <template x-for="(meta, biasKey) in marketBiases" :key="biasKey">
                                <option :value="biasKey" x-text="meta.label"></option>
                            </template>
                        </select>
                    </div>

                    <div class="md:col-span-4">
                        <label for="em-saved-recorded-only" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700">
                            <input
                                id="em-saved-recorded-only"
                                x-model="filterOnlyRecorded"
                                @change="fetchSavedSnapshots()"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600"
                            >
                            Hanya yang sudah punya catatan perilaku
                        </label>
                    </div>
                </div>

                <p x-cloak x-show="snapshotsError" x-text="snapshotsError" role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800"></p>

                <div x-cloak x-show="loadingSnapshots" class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-600">
                    Memuat riwayat level tersimpan...
                </div>

                <div x-cloak x-show="!loadingSnapshots && savedSnapshots.length === 0" class="empty-state">
                    <span class="empty-state-icon"><x-icon name="bookmark" /></span>
                    <h3 x-text="(searchQuery || filterBias !== 'all' || filterOnlyRecorded) ? 'Tidak ada catatan yang cocok' : 'Belum ada level tersimpan'"></h3>
                    <p x-text="(searchQuery || filterBias !== 'all' || filterOnlyRecorded) ? 'Ubah kata kunci pencarian atau reset filter untuk melihat semua catatan.' : 'Hitung level pada kalkulator di atas, lalu klik Simpan Level untuk mulai mencatat perilaku harga.'"></p>
                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                        <button
                            x-show="searchQuery || filterBias !== 'all' || filterOnlyRecorded"
                            type="button"
                            @click="searchQuery = ''; filterBias = 'all'; filterOnlyRecorded = false; fetchSavedSnapshots();"
                            class="ui-button ui-button--secondary"
                        >Reset Filter</button>
                        <button
                            x-show="!searchQuery && filterBias === 'all' && !filterOnlyRecorded"
                            type="button"
                            @click="openSaveModal()"
                            :disabled="!result"
                            class="ui-button ui-button--primary"
                        >Simpan Level Saat Ini</button>
                    </div>
                </div>

                <div x-cloak x-show="!loadingSnapshots && savedSnapshots.length > 0" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <template x-for="snap in savedSnapshots" :key="snap.id">
                        <article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-slate-50/60 p-5 transition hover:border-teal-300 hover:bg-white">
                            <div class="space-y-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <a :href="snap.show_url" class="text-base font-bold text-slate-900 underline-offset-4 hover:text-teal-800 hover:underline" x-text="snap.title"></a>
                                        <p class="mt-1 text-xs text-slate-500">
                                            <span x-text="snap.symbol" class="font-semibold text-slate-700"></span>
                                            <span> · T = <span x-text="snap.days"></span> hari</span>
                                            <template x-if="snap.session_date_display">
                                                <span> · Ref: <span x-text="snap.session_date_display"></span></span>
                                            </template>
                                            <span> · Disimpan <span x-text="snap.created_at_display"></span></span>
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <span :class="snap.market_bias_badge_class" x-text="snap.market_bias_label" class="rounded-lg border px-2.5 py-1 text-xs font-semibold"></span>
                                        <span :class="snap.regime_badge_class" x-text="snap.regime_label" class="rounded-lg border px-2.5 py-1 text-xs font-semibold"></span>
                                    </div>
                                </div>

                                <dl class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                    <div class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                                        <dt class="text-[11px] font-medium text-slate-500">Anchor (S)</dt>
                                        <dd x-text="snap.spot_formatted" class="mt-0.5 font-mono text-sm font-bold text-slate-900"></dd>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                                        <dt class="text-[11px] font-medium text-slate-500">IV Tahunan</dt>
                                        <dd x-text="snap.iv_formatted + '%'" class="mt-0.5 font-mono text-sm font-bold text-slate-900"></dd>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                                        <dt class="text-[11px] font-medium text-slate-500">1σ Move</dt>
                                        <dd x-text="'±' + snap.expected_move_formatted" class="mt-0.5 font-mono text-sm font-bold text-teal-800"></dd>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                                        <dt class="text-[11px] font-medium text-slate-500">Rentang ±1σ</dt>
                                        <dd class="mt-0.5 font-mono text-xs font-bold text-slate-800">
                                            <span x-text="snap.lower1_formatted"></span>–<span x-text="snap.upper1_formatted"></span>
                                        </dd>
                                    </div>
                                </dl>

                                <p x-show="snap.notes" x-text="snap.notes" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-slate-600"></p>

                                <div class="space-y-2 rounded-xl border border-slate-200 bg-white p-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-xs font-semibold text-slate-700">Catatan Perilaku Level</span>
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-700" x-text="snap.recorded_count + ' / ' + snap.levels_count + ' level dicatat'"></span>
                                    </div>

                                    <p x-show="snap.recorded_highlights.length === 0" class="text-xs text-slate-500">
                                        Belum ada perilaku level yang dicatat. Buka detail untuk mencatat reaksi harga.
                                    </p>

                                    <ul x-show="snap.recorded_highlights.length > 0" class="space-y-1.5">
                                        <template x-for="item in snap.recorded_highlights" :key="item.id">
                                            <li class="flex flex-wrap items-baseline gap-2 text-xs">
                                                <span class="font-mono font-bold text-slate-800" x-text="item.label + ' (' + item.price_formatted + ')'"></span>
                                                <span :class="item.behavior_badge_class" x-text="item.behavior_label" class="rounded border px-1.5 py-0.5 text-[11px] font-semibold"></span>
                                                <span x-show="item.touched_session" x-text="item.touched_session" class="text-slate-500"></span>
                                                <span x-show="item.behavior_note" x-text="item.behavior_note" class="text-slate-600"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-4">
                                <a :href="snap.show_url" class="ui-button ui-button--primary">
                                    <x-icon name="eye" class="h-4 w-4" />
                                    <span>Lihat &amp; Catat Perilaku</span>
                                </a>
                                <button type="button" @click="loadSnapshotIntoCalculator(snap)" class="ui-button ui-button--secondary">
                                    <x-icon name="refresh" class="h-4 w-4" />
                                    <span>Muat ke Kalkulator</span>
                                </button>
                                <button type="button" @click="confirmDeleteSnapshot(snap)" class="ui-button ui-button--secondary ml-auto border-red-200 text-red-700 hover:border-red-300 hover:bg-red-50">
                                    <x-icon name="trash" class="h-4 w-4" />
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </article>
                    </template>
                </div>
            </section>
        </div>

        {{-- SAVE SNAPSHOT MODAL --}}
        <x-modal name="save-expected-move" focusable maxWidth="lg">
            <form @submit.prevent="submitSnapshot()" class="p-6 space-y-5" novalidate>
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-bold text-slate-900">Simpan Level Expected Move</h2>
                    <p class="mt-1 text-sm text-slate-500">Simpan parameter beserta seluruh level grid agar bisa dilihat dan dicatat perilakunya sewaktu-waktu.</p>
                </div>

                <div x-show="result" class="grid grid-cols-2 gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs sm:grid-cols-4">
                    <div>
                        <p class="text-slate-500">Anchor</p>
                        <p class="mt-0.5 font-mono font-bold text-slate-900" x-text="spot"></p>
                    </div>
                    <div>
                        <p class="text-slate-500">IV Tahunan</p>
                        <p class="mt-0.5 font-mono font-bold text-slate-900" x-text="ivPercent + '%'"></p>
                    </div>
                    <div>
                        <p class="text-slate-500">Horizon</p>
                        <p class="mt-0.5 font-mono font-bold text-slate-900" x-text="days + ' hari'"></p>
                    </div>
                    <div>
                        <p class="text-slate-500">Level Grid</p>
                        <p class="mt-0.5 font-mono font-bold text-teal-800" x-text="levels.length + ' level (' + recordedDraftCount + ' dicatat)'"></p>
                    </div>
                </div>

                <div x-cloak x-show="saveError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" x-text="saveError"></div>

                <div class="space-y-4">
                    <div>
                        <label for="em-save-title" class="form-label">Judul Catatan</label>
                        <input
                            id="em-save-title"
                            x-model="saveForm.title"
                            type="text"
                            maxlength="120"
                            required
                            placeholder="Contoh: EUR/USD Harian 19 Des 2026"
                            aria-describedby="em-save-title-error"
                            :aria-invalid="!!saveFieldErrors.title"
                            class="form-input mt-1.5 w-full"
                        >
                        <p id="em-save-title-error" x-cloak x-show="saveFieldErrors.title" x-text="saveFieldErrors.title" class="mt-1.5 text-xs font-medium text-red-700"></p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="em-save-symbol" class="form-label">Simbol</label>
                            <input
                                id="em-save-symbol"
                                x-model="saveForm.symbol"
                                type="text"
                                list="em-symbol-presets"
                                maxlength="30"
                                required
                                placeholder="XAU/USD"
                                aria-describedby="em-save-symbol-error"
                                :aria-invalid="!!saveFieldErrors.symbol"
                                class="form-input mt-1.5 w-full font-mono uppercase"
                            >
                            <p id="em-save-symbol-error" x-cloak x-show="saveFieldErrors.symbol" x-text="saveFieldErrors.symbol" class="mt-1.5 text-xs font-medium text-red-700"></p>
                        </div>

                        <div>
                            <label for="em-save-date" class="form-label">Tanggal Referensi</label>
                            <input
                                id="em-save-date"
                                x-model="saveForm.session_date"
                                type="date"
                                aria-describedby="em-save-date-error"
                                :aria-invalid="!!saveFieldErrors.session_date"
                                class="form-input mt-1.5 w-full"
                            >
                            <p id="em-save-date-error" x-cloak x-show="saveFieldErrors.session_date" x-text="saveFieldErrors.session_date" class="mt-1.5 text-xs font-medium text-red-700"></p>
                        </div>

                        <div>
                            <label for="em-save-bias" class="form-label">Bias Pasar</label>
                            <select
                                id="em-save-bias"
                                x-model="saveForm.market_bias"
                                class="form-input mt-1.5 w-full"
                            >
                                <template x-for="(meta, biasKey) in marketBiases" :key="biasKey">
                                    <option :value="biasKey" x-text="meta.label"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="em-save-notes" class="form-label">Catatan Umum Setup <span class="font-normal text-slate-500">(opsional)</span></label>
                        <textarea
                            id="em-save-notes"
                            x-model="saveForm.notes"
                            rows="3"
                            maxlength="2000"
                            placeholder="Catat konteks pasar, rilis berita, atau fokus area yang dipantau..."
                            class="form-input mt-1.5 w-full"
                        ></textarea>
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" @click="$dispatch('close-modal', 'save-expected-move')" class="ui-button ui-button--secondary">Batal</button>
                    <button type="submit" :disabled="savingSnapshot || !result" class="ui-button ui-button--primary">
                        <x-icon name="bookmark" class="h-4 w-4" />
                        <span x-text="savingSnapshot ? 'Menyimpan...' : 'Simpan ke Riwayat'"></span>
                    </button>
                </div>
            </form>
        </x-modal>

        {{-- IMPORT GVZ CSV MODAL --}}
        <x-modal name="import-gvz-csv" focusable maxWidth="md">
            <form method="POST" action="{{ route('trading-tool.expected-move.gvz-import') }}" enctype="multipart/form-data" @submit.prevent="submitGvzCsv()" class="space-y-5 p-6">
                @csrf
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-bold text-slate-900">Import CSV Riwayat GVZ</h2>
                    <p class="mt-1 text-sm text-slate-500">Data baru disimpan ke database lokal; tanggal yang sudah ada otomatis dilewati tanpa duplikat.</p>
                </div>

                <div x-cloak x-show="gvzImportError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" x-text="gvzImportError"></div>

                <div>
                    <label for="em-gvz-csv-file" class="form-label">Pilih file CSV</label>
                    <input
                        id="em-gvz-csv-file"
                        x-ref="gvzCsvInput"
                        name="file"
                        type="file"
                        accept=".csv,text/csv,text/plain"
                        required
                        class="mt-2 block w-full rounded-xl border border-slate-300 bg-white p-2 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-teal-800 hover:file:bg-teal-100"
                    >
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">
                        Mendukung format Cboe tanpa atau dengan header (<code class="rounded bg-slate-100 px-1 text-slate-800">12/02/2026,28.260000</code> atau <code class="rounded bg-slate-100 px-1 text-slate-800">DATE,GVZ</code>) maupun export TradingView (<code class="rounded bg-slate-100 px-1 text-slate-800">time,...,close</code>). Maksimal 5 MB.
                    </p>
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" @click="$dispatch('close-modal', 'import-gvz-csv')" class="ui-button ui-button--secondary">Batal</button>
                    <button type="submit" :disabled="importingGvz" class="ui-button ui-button--primary">
                        <x-icon name="plus" class="h-4 w-4" />
                        <span x-text="importingGvz ? 'Mengimpor...' : 'Import CSV'"></span>
                    </button>
                </div>
            </form>
        </x-modal>

        {{-- DELETE CONFIRMATION MODAL --}}
        <x-modal name="delete-expected-move-snapshot" focusable maxWidth="md">
            <div class="p-6 space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Hapus catatan level?</h2>
                <p class="text-sm text-slate-600">
                    Catatan <strong x-text="snapshotPendingDelete?.title" class="text-slate-900"></strong> beserta seluruh perilaku level di dalamnya akan dihapus permanen.
                </p>
                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" @click="$dispatch('close-modal', 'delete-expected-move-snapshot')" class="ui-button ui-button--secondary">Batal</button>
                    <button type="button" @click="deleteConfirmedSnapshot()" :disabled="deletingSnapshotId !== null" class="ui-button ui-button--danger">
                        <span x-text="deletingSnapshotId !== null ? 'Menghapus...' : 'Hapus Catatan'"></span>
                    </button>
                </div>
            </div>
        </x-modal>

        <div role="status" aria-live="polite" aria-atomic="true" class="pointer-events-none fixed bottom-5 left-4 right-4 z-50 sm:left-auto sm:max-w-sm">
            <p x-cloak x-show="notice" x-transition x-text="notice" :class="noticeError ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'" class="rounded-xl border px-4 py-3 text-sm font-medium shadow-lg"></p>
        </div>
        <textarea x-ref="clipboard" aria-hidden="true" tabindex="-1" readonly class="fixed -left-[9999px] top-0 opacity-0"></textarea>
    </div>
</x-app-layout>
