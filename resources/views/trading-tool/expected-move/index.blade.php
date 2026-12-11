<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold leading-tight text-gray-800">Expected Move XAU/USD</h1>
            <p class="mt-1 text-sm text-gray-500">Estimasi rentang harga dari implied volatility, dengan grid 12,5% hingga ±200%.</p>
        </div>
    </x-slot>

    <div x-data="expectedMove" class="min-h-screen bg-slate-50 py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <noscript>
                <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Aktifkan JavaScript untuk menghitung Expected Move dan menyalin level harga.</p>
            </noscript>

            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-700">Kalkulator volatilitas · Basis 365 hari</p>
                    <p class="mt-1 text-sm text-gray-600">Ubah parameter untuk memperbarui hasil secara langsung. Data contoh bukan harga live.</p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-3">
                    <div class="rounded-xl border border-gray-200 bg-white px-4 py-2">
                        <p class="text-xs text-gray-500">Jam UTC · perangkat Anda</p>
                        <p x-text="utcClock" class="font-mono text-sm font-bold text-gray-800">--:--:-- UTC</p>
                    </div>
                    <button type="button" @click="resetSample(); notify('Contoh data dimuat: Anchor 3785.665, GVZ 30.59%.')" class="rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">Muat Contoh Data</button>
                </div>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <div class="min-w-0 space-y-6 lg:col-span-5">
                    <section aria-labelledby="parameters-heading" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-6">
                        <h2 id="parameters-heading" class="text-lg font-bold text-gray-900">Parameter Pasar</h2>
                        <p class="mt-1 text-sm text-gray-500">Masukkan harga anchor dan IV tahunan dari GVZ.</p>

                        <form @submit.prevent class="mt-5 space-y-5" novalidate>
                            <div>
                                <label for="em-spot" class="block text-sm font-semibold text-gray-700">Harga Anchor / Daily Open (S)</label>
                                <div class="relative mt-2">
                                    <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-500">$</span>
                                    <input id="em-spot" x-model="spot" type="number" inputmode="decimal" min="0" step="any" value="3785.665" required aria-describedby="em-spot-help em-spot-error" :aria-invalid="!!errors.spot" class="w-full rounded-xl border-gray-300 pl-8 font-mono shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                                <p id="em-spot-help" class="mt-2 text-xs leading-relaxed text-gray-500">Gunakan Daily Open atau Weekly Open sesuai feed broker. Masukkan desimal dengan titik, tanpa pemisah ribuan.</p>
                                <p id="em-spot-error" x-cloak x-show="errors.spot" x-text="errors.spot" class="mt-2 text-xs font-medium text-red-600"></p>
                            </div>

                            <div>
                                <label for="em-iv" class="block text-sm font-semibold text-gray-700">Implied Volatility / CBOE:GVZ (%)</label>
                                <div class="relative mt-2">
                                    <input id="em-iv" x-model="ivPercent" type="number" inputmode="decimal" min="0" step="any" value="30.59" required aria-describedby="em-iv-help em-iv-error" :aria-invalid="!!errors.ivPercent" class="w-full rounded-xl border-gray-300 pr-10 font-mono shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-gray-500">%</span>
                                </div>
                                <p id="em-iv-help" class="mt-2 text-xs leading-relaxed text-gray-500">Lihat simbol <code class="rounded bg-slate-100 px-1 text-indigo-700">CBOE:GVZ</code> di TradingView. Nilai 15 berarti IV tahunan 15%, bukan 0,15.</p>
                                <p id="em-iv-error" x-cloak x-show="errors.ivPercent" x-text="errors.ivPercent" class="mt-2 text-xs font-medium text-red-600"></p>
                            </div>

                            <fieldset>
                                <legend class="text-sm font-semibold text-gray-700">Horizon Waktu (T)</legend>
                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <button type="button" @click="days = '1'" :aria-pressed="Number(days) === 1" :class="Number(days) === 1 ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" class="rounded-xl border px-3 py-3 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">Harian (1 hari)</button>
                                    <button type="button" @click="days = '5'" :aria-pressed="Number(days) === 5" :class="Number(days) === 5 ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" class="rounded-xl border px-3 py-3 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">Mingguan (5 hari)</button>
                                </div>
                                <label for="em-days" class="mt-3 block text-xs font-medium text-gray-600">Custom jumlah hari (1–365)</label>
                                <input id="em-days" x-model="days" type="number" inputmode="numeric" min="1" max="365" step="1" value="1" required aria-describedby="em-days-help em-days-error" :aria-invalid="!!errors.days" class="mt-1 w-full rounded-xl border-gray-300 font-mono shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <p id="em-days-help" class="mt-2 text-xs leading-relaxed text-gray-500">Preset mingguan memakai T = 5, mengikuti contoh. Untuk 7 hari kalender, isi 7. Penyebut rumus tetap 365.</p>
                                <p id="em-days-error" x-cloak x-show="errors.days" x-text="errors.days" class="mt-2 text-xs font-medium text-red-600"></p>
                            </fieldset>

                            <fieldset class="border-t border-gray-100 pt-4">
                                <legend class="text-xs font-medium text-gray-600">Presisi Desimal Harga</legend>
                                <div class="mt-2 flex gap-2">
                                    <button type="button" @click="decimals = 2" :aria-pressed="decimals === 2" :class="decimals === 2 ? 'border-indigo-300 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50'" class="rounded-lg border px-3 py-2 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">2 Desimal</button>
                                    <button type="button" @click="decimals = 3" :aria-pressed="decimals === 3" :class="decimals === 3 ? 'border-indigo-300 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50'" class="rounded-lg border px-3 py-2 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">3 Desimal</button>
                                </div>
                            </fieldset>
                        </form>
                    </section>

                    <section aria-labelledby="summary-heading" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 id="summary-heading" class="text-lg font-bold text-gray-900">Ringkasan Volatilitas</h2>
                            <span x-text="regime.label" :class="{ 'bg-sky-50 text-sky-700': regime.key === 'low', 'bg-emerald-50 text-emerald-700': regime.key === 'normal', 'bg-rose-50 text-rose-700': regime.key === 'high', 'bg-gray-100 text-gray-600': regime.key === 'invalid' }" class="rounded-lg px-2 py-1 text-xs font-semibold"></span>
                        </div>
                        <p x-text="result ? '√(' + days + '/365) = ' + result.timeFactor.toFixed(5) : 'Lengkapi parameter yang valid.'" class="mt-2 font-mono text-xs text-gray-500"></p>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2" aria-live="polite" aria-atomic="true">
                            <div class="min-w-0 rounded-2xl border border-indigo-100 bg-indigo-50 p-4">
                                <h3 class="text-xs font-semibold text-indigo-700">Expected Move (1σ)</h3>
                                <p id="em-result-move" x-text="result ? '±$' + formatPrice(result.expectedMove) : '—'" class="mt-2 break-words font-mono text-2xl font-bold text-gray-900">—</p>
                                <p x-text="result ? formatPrice(result.expectedMove * 10, 1) + ' pips*' : 'Menunggu input valid'" class="mt-1 text-xs text-gray-600"></p>
                            </div>
                            <div class="min-w-0 rounded-2xl border border-sky-100 bg-sky-50 p-4">
                                <h3 class="text-xs font-semibold text-sky-700">1 Interval (12,5%)</h3>
                                <p id="em-result-interval" x-text="result ? '$' + formatPrice(result.interval) : '—'" class="mt-2 break-words font-mono text-2xl font-bold text-gray-900">—</p>
                                <p x-text="result ? formatPrice(result.interval * 10, 1) + ' pips* per tingkat' : 'Menunggu input valid'" class="mt-1 text-xs text-gray-600"></p>
                            </div>
                        </div>

                        <dl class="mt-4 divide-y divide-gray-100 rounded-2xl border border-gray-100 px-4 text-xs">
                            <div class="flex flex-wrap justify-between gap-2 py-3"><dt class="font-semibold text-rose-700">Upper Extreme (+2σ / +200%)</dt><dd id="em-upper-2" x-text="result ? '$' + formatPrice(result.upper2) : '—'" class="font-mono font-bold text-gray-900"></dd></div>
                            <div class="flex flex-wrap justify-between gap-2 py-3"><dt class="font-semibold text-indigo-700">Upper Expected (+1σ / +100%)</dt><dd id="em-upper-1" x-text="result ? '$' + formatPrice(result.upper1) : '—'" class="font-mono font-bold text-gray-900"></dd></div>
                            <div class="flex flex-wrap justify-between gap-2 py-3"><dt class="font-semibold text-emerald-700">Lower Expected (−1σ / −100%)</dt><dd id="em-lower-1" x-text="result ? '$' + formatPrice(result.lower1) : '—'" class="font-mono font-bold text-gray-900"></dd></div>
                            <div class="flex flex-wrap justify-between gap-2 py-3"><dt class="font-semibold text-rose-700">Lower Extreme (−2σ / −200%)</dt><dd id="em-lower-2" x-text="result ? '$' + formatPrice(result.lower2) : '—'" class="font-mono font-bold text-gray-900"></dd></div>
                        </dl>

                        <p x-text="regime.hint" class="mt-4 rounded-xl border border-amber-100 bg-amber-50 p-4 text-xs leading-relaxed text-amber-900"></p>
                        <p x-cloak x-show="!result" class="mt-4 text-sm font-medium text-red-600" role="status">Hasil belum tersedia. Periksa input; nilai yang terlalu besar juga tidak dapat dihitung.</p>
                        <p x-cloak x-show="result && result.lower2 < 0" class="mt-4 text-xs leading-relaxed text-amber-800">Model linear menghasilkan level negatif pada parameter ini. Level tersebut tidak dapat digunakan sebagai harga XAU/USD.</p>
                        <p class="mt-3 text-xs leading-relaxed text-gray-500">*Konvensi contoh: 1 pip = $0,10. Definisi pip dapat berbeda antar broker.</p>

                        <div class="mt-5 flex flex-col gap-2 sm:flex-row lg:flex-col xl:flex-row">
                            <button type="button" @click="copyAll()" :disabled="!result" class="rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-indigo-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">Salin Semua Level (Teks)</button>
                            <button type="button" @click="copyAll('csv')" :disabled="!result" class="rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-50">Salin Daftar Angka</button>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">Yang disalin hanya level yang sedang ditampilkan, tanpa pemisah ribuan.</p>
                    </section>

                    <section aria-labelledby="formula-heading" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-6">
                        <h2 id="formula-heading" class="text-base font-bold text-gray-900">Rumus & Asumsi Model</h2>
                        <p class="mt-3 rounded-xl bg-slate-50 p-3 font-mono text-sm leading-relaxed text-indigo-800">EM = S × (IV / 100) × √(T / 365)</p>
                        <p class="mt-3 text-xs leading-relaxed text-gray-600">Harga level = S + (Grid % / 100) × EM. Interval 12,5% = EM × 0,125. Perhitungan memakai presisi penuh; pembulatan hanya untuk tampilan dan salinan.</p>
                        <p class="mt-3 text-xs leading-relaxed text-gray-500">GVZ digunakan sebagai proksi volatilitas XAU/USD. Dalam asumsi distribusi normal, rentang ±1σ mencakup sekitar 68,3% dan ±2σ sekitar 95,4% hasil model, bukan probabilitas aktual yang dijamin. ±2σ bukan batas maksimum pergerakan. Bukan rekomendasi transaksi.</p>
                    </section>
                </div>

                <section aria-labelledby="grid-heading" class="min-w-0 overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-gray-100 lg:col-span-7">
                    <div class="space-y-4 border-b border-gray-100 p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 id="grid-heading" class="text-lg font-bold text-gray-900">Peta Grid Key Level</h2>
                                <p class="mt-1 text-xs leading-relaxed text-gray-500">Interval 12,5%. Klik baris atau tombol Salin untuk menyalin harga.</p>
                            </div>
                            <span x-text="levels.length + ' level'" class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-semibold text-gray-600"></span>
                        </div>
                        <label for="em-extremes" class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-gray-700">
                            <input id="em-extremes" x-model="showExtremes" type="checkbox" checked class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            Tampilkan ekstensi (±112,5% – ±200%)
                        </label>
                    </div>

                    <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel grid level Expected Move">
                        <table class="w-full border-collapse text-left text-sm">
                            <caption class="sr-only">Level harga XAU/USD dari persentase Expected Move, diurutkan dari atas ke bawah.</caption>
                            <thead class="border-b border-gray-200 bg-slate-50 text-xs text-gray-600">
                                <tr>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Grid %</th>
                                    <th scope="col" class="px-3 py-3 font-semibold">Deviasi</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Harga Level</th>
                                    <th scope="col" class="hidden px-4 py-3 font-semibold xl:table-cell">Zona / Referensi</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="em-levels" class="divide-y divide-gray-100">
                                <template x-for="level in levels" :key="level.pct">
                                    <tr @click="copyText(level.rawPrice, 'Harga ' + level.label)" :class="{ 'bg-amber-50 hover:bg-amber-100': level.tier === 'anchor', 'bg-indigo-50 hover:bg-indigo-100': level.tier === 'major', 'bg-sky-50 hover:bg-sky-100': level.tier === 'reaction', 'bg-rose-50 hover:bg-rose-100': level.tier === 'extreme', 'hover:bg-slate-50': level.tier === 'minor' }" class="cursor-pointer transition">
                                        <th scope="row" x-text="level.label" :class="{ 'text-amber-800': level.tier === 'anchor', 'text-indigo-700': level.tier === 'major', 'text-sky-700': level.tier === 'reaction', 'text-rose-700': level.tier === 'extreme', 'text-gray-600': level.tier === 'minor' }" class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold"></th>
                                        <td x-text="level.sigma" class="whitespace-nowrap px-3 py-3 font-mono text-xs text-gray-600"></td>
                                        <td x-text="'$' + formatPrice(level.price)" class="whitespace-nowrap px-4 py-3 font-mono font-bold text-gray-900"></td>
                                        <td x-text="level.description" class="hidden px-4 py-3 text-xs leading-relaxed text-gray-600 xl:table-cell"></td>
                                        <td class="px-4 py-2 text-right"><button type="button" @click.stop="copyText(level.rawPrice, 'Harga ' + level.label)" :aria-label="'Salin harga level ' + level.label" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-indigo-300 hover:text-indigo-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">Salin</button></td>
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
        </div>

        <div role="status" aria-live="polite" aria-atomic="true" class="pointer-events-none fixed bottom-5 left-4 right-4 z-50 sm:left-auto sm:max-w-sm">
            <p x-cloak x-show="notice" x-transition x-text="notice" :class="noticeError ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'" class="rounded-xl border px-4 py-3 text-sm font-medium shadow-lg"></p>
        </div>
        <textarea x-ref="clipboard" aria-hidden="true" tabindex="-1" readonly class="fixed -left-[9999px] top-0 opacity-0"></textarea>
    </div>
</x-app-layout>
