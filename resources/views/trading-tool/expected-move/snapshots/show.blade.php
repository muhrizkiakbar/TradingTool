@php
    $spot = (float) $snapshot->spot_price;
    $move = (float) $snapshot->expected_move;
    $normalizedSymbol = strtoupper(str_replace(['/', '-', ' '], '', (string) $snapshot->symbol));
    $ivLabel = in_array($normalizedSymbol, ['XAUUSD', 'GOLD'], true) || str_starts_with($normalizedSymbol, 'XAU') ? 'GVZ' : 'IV';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl font-bold leading-tight text-gray-800">{{ $snapshot->title }}</h1>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $snapshot->symbol }} · Anchor {{ $snapshot->formatPrice($snapshot->spot_price) }} · {{ $ivLabel }} {{ rtrim(rtrim((string) $snapshot->iv_percent, '0'), '.') }}% · Horizon {{ $snapshot->days }} hari
                </p>
            </div>
            <div class="reference-actions mt-0 flex flex-wrap items-center gap-2 print:hidden">
                <a href="{{ route('trading-tool.expected-move.index') }}" class="ui-button ui-button--secondary">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    <span>Kembali ke Kalkulator</span>
                </a>
                <a href="{{ route('trading-tool.expected-move.index', ['snapshot' => $snapshot->id]) }}" class="ui-button ui-button--secondary">
                    <x-icon name="refresh" class="h-4 w-4" />
                    <span>Muat ke Kalkulator</span>
                </a>
                <a href="{{ route('trading-journals.index', ['expected_move_snapshot_id' => $snapshot->id]) }}" class="ui-button ui-button--secondary">
                    <x-icon name="journal" class="h-4 w-4 text-teal-700" />
                    <span>Catat di Jurnal</span>
                </a>
                <button type="button" onclick="window.print()" class="ui-button ui-button--secondary">
                    <x-icon name="print" class="h-4 w-4" />
                    <span>Cetak</span>
                </button>
            </div>
        </div>
    </x-slot>

    <div x-data="expectedMoveSnapshot" class="workspace-page">
        <script type="application/json" id="em-snapshot-bootstrap">@json($initialDetailData)</script>

        <datalist id="em-detail-session-presets">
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

            @if ($errors->any())
                <div x-data x-init="$el.focus()" tabindex="-1" role="alert" class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-bold">Periksa kembali isian Anda:</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                {{-- PARAMETER & BEHAVIOR SUMMARY --}}
                <section aria-labelledby="snapshot-summary-heading" class="workspace-panel space-y-5 xl:col-span-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="snapshot-summary-heading" class="text-lg font-bold text-slate-900">Ringkasan Level &amp; Perilaku</h2>
                        <span class="rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $snapshot->regimeMeta()['badge_class'] }}">
                            {{ $snapshot->regimeMeta()['label'] }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4">
                            <p class="text-xs font-semibold text-indigo-700">Market Maker Level (1σ)</p>
                            <p class="mt-1 font-mono text-xl font-bold text-slate-900">±{{ $snapshot->formatPrice($move) }}</p>
                        </div>
                        <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4">
                            <p class="text-xs font-semibold text-sky-700">1 Interval (12,5%)</p>
                            <p class="mt-1 font-mono text-xl font-bold text-slate-900">{{ $snapshot->formatPrice($snapshot->interval_size) }}</p>
                        </div>
                    </div>

                    <dl class="divide-y divide-slate-100 rounded-2xl border border-slate-100 px-4 text-xs">
                        <div class="flex justify-between gap-2 py-2.5"><dt class="font-semibold text-rose-700">Upper Extreme (+2σ)</dt><dd class="font-mono font-bold text-slate-900">{{ $snapshot->formatPrice($spot + 2 * $move) }}</dd></div>
                        <div class="flex justify-between gap-2 py-2.5"><dt class="font-semibold text-indigo-700">Upper Expected (+1σ)</dt><dd class="font-mono font-bold text-slate-900">{{ $snapshot->formatPrice($spot + $move) }}</dd></div>
                        <div class="flex justify-between gap-2 py-2.5"><dt class="font-semibold text-amber-800">Anchor / Daily Open (0%)</dt><dd class="font-mono font-bold text-slate-900">{{ $snapshot->formatPrice($spot) }}</dd></div>
                        <div class="flex justify-between gap-2 py-2.5"><dt class="font-semibold text-emerald-700">Lower Expected (−1σ)</dt><dd class="font-mono font-bold text-slate-900">{{ $snapshot->formatPrice($spot - $move) }}</dd></div>
                        <div class="flex justify-between gap-2 py-2.5"><dt class="font-semibold text-rose-700">Lower Extreme (−2σ)</dt><dd class="font-mono font-bold text-slate-900">{{ $snapshot->formatPrice($spot - 2 * $move) }}</dd></div>
                    </dl>

                    <div class="space-y-3 border-t border-slate-100 pt-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Rekap Perilaku Tercatat</h3>
                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">Sudah Dicatat</p>
                                <p class="mt-0.5 font-mono text-base font-bold text-teal-800">
                                    <span x-text="behaviorSummary.recorded">{{ $snapshot->levels->filter->isRecorded()->count() }}</span>
                                    <span class="text-xs font-normal text-slate-500">/ <span x-text="behaviorSummary.total">{{ $snapshot->levels->count() }}</span></span>
                                </p>
                            </div>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-[11px] text-emerald-800">Rejection</p>
                                <p class="mt-0.5 font-mono text-base font-bold text-emerald-900" x-text="behaviorSummary.rejection">0</p>
                            </div>
                            <div class="rounded-xl border border-teal-200 bg-teal-50 p-3">
                                <p class="text-[11px] text-teal-800">Breakout</p>
                                <p class="mt-0.5 font-mono text-base font-bold text-teal-900" x-text="behaviorSummary.breakout">0</p>
                            </div>
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3">
                                <p class="text-[11px] text-amber-900">Liquidity Sweep</p>
                                <p class="mt-0.5 font-mono text-base font-bold text-amber-900" x-text="behaviorSummary.sweep">0</p>
                            </div>
                            <div class="rounded-xl border border-sky-200 bg-sky-50 p-3">
                                <p class="text-[11px] text-sky-800">Konsolidasi</p>
                                <p class="mt-0.5 font-mono text-base font-bold text-sky-900" x-text="behaviorSummary.consolidation">0</p>
                            </div>
                            <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-3">
                                <p class="text-[11px] text-indigo-800">Retest / Magnet</p>
                                <p class="mt-0.5 font-mono text-base font-bold text-indigo-900" x-text="behaviorSummary.retest + behaviorSummary.magnet + behaviorSummary.other">0</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 print:hidden">
                        <button type="button" @click="copyReport()" class="ui-button ui-button--secondary">
                            <x-icon name="copy" class="h-4 w-4" />
                            <span>Salin Semua Level &amp; Perilaku</span>
                        </button>
                    </div>
                </section>

                {{-- METADATA EDITOR --}}
                <section aria-labelledby="snapshot-meta-heading" class="workspace-panel space-y-4 xl:col-span-7">
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-4">
                        <div>
                            <h2 id="snapshot-meta-heading" class="text-lg font-bold text-slate-900">Info &amp; Catatan Umum Setup</h2>
                            <p class="mt-1 text-sm text-slate-500">Perbarui judul, tanggal referensi, bias pasar, atau catatan utama hari itu.</p>
                        </div>
                        <form
                            method="POST"
                            action="{{ route('trading-tool.expected-move.snapshots.destroy', $snapshot) }}"
                            onsubmit="return confirm('Hapus catatan level ini beserta semua perilaku levelnya?')"
                            class="print:hidden"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ui-button ui-button--secondary border-red-200 text-red-700 hover:border-red-300 hover:bg-red-50">
                                <x-icon name="trash" class="h-4 w-4" />
                                <span>Hapus Catatan</span>
                            </button>
                        </form>
                    </div>

                    <div x-cloak x-show="metadataError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" x-text="metadataError"></div>

                    <form method="POST" action="{{ route('trading-tool.expected-move.snapshots.update', $snapshot) }}" @submit.prevent="saveMetadata()" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="meta-title" class="form-label">Judul Catatan</label>
                            <input
                                id="meta-title"
                                name="title"
                                type="text"
                                maxlength="120"
                                required
                                x-model="metadataForm.title"
                                value="{{ old('title', $snapshot->title) }}"
                                aria-describedby="meta-title-error"
                                :aria-invalid="!!metadataFieldErrors.title"
                                class="form-input mt-1.5 w-full"
                            >
                            <p id="meta-title-error" x-cloak x-show="metadataFieldErrors.title" x-text="metadataFieldErrors.title" class="mt-1.5 text-xs font-medium text-red-700"></p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label for="meta-symbol" class="form-label">Simbol</label>
                                <input
                                    id="meta-symbol"
                                    name="symbol"
                                    type="text"
                                    maxlength="30"
                                    required
                                    x-model="metadataForm.symbol"
                                    value="{{ old('symbol', $snapshot->symbol) }}"
                                    class="form-input mt-1.5 w-full font-mono uppercase"
                                >
                            </div>
                            <div>
                                <label for="meta-date" class="form-label">Tanggal Referensi</label>
                                <input
                                    id="meta-date"
                                    name="session_date"
                                    type="date"
                                    x-model="metadataForm.session_date"
                                    value="{{ old('session_date', $snapshot->session_date?->format('Y-m-d')) }}"
                                    class="form-input mt-1.5 w-full"
                                >
                            </div>
                            <div>
                                <label for="meta-bias" class="form-label">Bias Pasar</label>
                                <select id="meta-bias" name="market_bias" x-model="metadataForm.market_bias" class="form-input mt-1.5 w-full">
                                    @foreach ($marketBiases as $biasKey => $biasMeta)
                                        <option value="{{ $biasKey }}" @selected(old('market_bias', $snapshot->market_bias) === $biasKey)>{{ $biasMeta['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="meta-notes" class="form-label">Catatan Umum</label>
                            <textarea
                                id="meta-notes"
                                name="notes"
                                rows="4"
                                maxlength="2000"
                                x-model="metadataForm.notes"
                                placeholder="Catat arah tren besar, jadwal berita penting, atau kesimpulan akhir hari..."
                                class="form-input mt-1.5 w-full"
                            >{{ old('notes', $snapshot->notes) }}</textarea>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 print:hidden">
                            <p class="text-xs text-slate-500">Disimpan pada {{ $snapshot->created_at?->timezone(config('app.timezone'))->format('d M Y H:i') }}</p>
                            <button type="submit" :disabled="savingMetadata" class="ui-button ui-button--primary">
                                <x-icon name="check" class="h-4 w-4" />
                                <span x-text="savingMetadata ? 'Menyimpan...' : 'Simpan Info Setup'"></span>
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            {{-- LEVEL BEHAVIOR TABLE --}}
            <section aria-labelledby="levels-behavior-heading" class="workspace-panel-flush">
                <div class="space-y-4 border-b border-slate-100 p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 id="levels-behavior-heading" class="text-lg font-bold text-slate-900">Catatan Tiap Level &amp; Perilaku Harga</h2>
                            <p id="em-snapshot-grid-help" class="mt-1 text-xs leading-relaxed text-slate-500">
                                Pilih perilaku harga dan tulis catatan pada level yang tersentuh. Anda dapat menyimpan satu baris langsung atau menyimpan semua perubahan sekaligus.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 print:hidden">
                            <span
                                x-cloak
                                x-show="hasUnsavedLevels"
                                class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-900"
                                x-text="dirtyLevels.length + ' level belum disimpan'"
                            ></span>
                            <button
                                type="button"
                                @click="saveAllLevels()"
                                :disabled="!hasUnsavedLevels || savingAllLevels"
                                class="ui-button ui-button--primary"
                            >
                                <x-icon name="check" class="h-4 w-4" />
                                <span x-text="savingAllLevels ? 'Menyimpan...' : 'Simpan Semua Perubahan'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-12 lg:items-center print:hidden">
                        <div class="lg:col-span-4">
                            <label for="detail-level-search" class="sr-only">Cari level atau catatan perilaku</label>
                            <div class="relative">
                                <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                    <x-icon name="search" class="h-4 w-4" />
                                </span>
                                <input
                                    id="detail-level-search"
                                    x-model="searchQuery"
                                    type="search"
                                    placeholder="Cari grid %, harga, sesi, atau catatan..."
                                    class="form-input w-full pl-9 text-sm"
                                >
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2 lg:col-span-5">
                            <button
                                type="button"
                                @click="viewFilter = 'all'"
                                :aria-pressed="viewFilter === 'all'"
                                :class="viewFilter === 'all' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold"
                            >Semua (<span x-text="behaviorSummary.total"></span>)</button>
                            <button
                                type="button"
                                @click="viewFilter = 'recorded'"
                                :aria-pressed="viewFilter === 'recorded'"
                                :class="viewFilter === 'recorded' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold"
                            >Sudah Dicatat (<span x-text="behaviorSummary.recorded"></span>)</button>
                            <button
                                type="button"
                                @click="viewFilter = 'untested'"
                                :aria-pressed="viewFilter === 'untested'"
                                :class="viewFilter === 'untested' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold"
                            >Belum Tersentuh</button>
                            <button
                                type="button"
                                @click="viewFilter = 'key'"
                                :aria-pressed="viewFilter === 'key'"
                                :class="viewFilter === 'key' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold"
                            >Zona Utama &amp; Reaksi</button>
                        </div>

                        <div class="lg:col-span-3">
                            <label for="detail-status-filter" class="sr-only">Filter berdasarkan jenis perilaku</label>
                            <select id="detail-status-filter" x-model="statusFilter" class="form-input w-full text-sm">
                                <option value="all">Semua jenis perilaku</option>
                                @foreach ($behaviorStatuses as $statusKey => $statusMeta)
                                    <option value="{{ $statusKey }}">{{ $statusMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <p x-cloak x-show="levelsError" x-text="levelsError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"></p>
                </div>

                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel level tersimpan dan catatan perilaku" aria-describedby="em-snapshot-grid-help">
                    <table class="w-full border-collapse text-left text-sm">
                        <caption class="sr-only">Daftar level Expected Move tersimpan beserta status dan catatan perilaku harga.</caption>
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs text-slate-600">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Grid %</th>
                                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Harga Level</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Fungsi / Zona Reaksi</th>
                                <th scope="col" class="min-w-[13rem] px-4 py-3 font-semibold">Perilaku Harga</th>
                                <th scope="col" class="min-w-[9rem] px-3 py-3 font-semibold">Sesi / Waktu</th>
                                <th scope="col" class="min-w-[17rem] px-4 py-3 font-semibold">Catatan Perilaku</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold print:hidden">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="level in filteredLevels" :key="level.id">
                                <tr :class="{
                                    'bg-amber-50/70': level.tier === 'anchor',
                                    'bg-indigo-50/50': level.tier === 'major',
                                    'bg-sky-50/50': level.tier === 'reaction',
                                    'bg-rose-50/40': level.tier === 'extreme',
                                    'bg-white': level.tier === 'minor'
                                }">
                                    <th scope="row" class="whitespace-nowrap px-4 py-3 align-top">
                                        <span
                                            x-text="level.label"
                                            :class="{
                                                'text-amber-800': level.tier === 'anchor',
                                                'text-indigo-700': level.tier === 'major',
                                                'text-sky-700': level.tier === 'reaction',
                                                'text-rose-700': level.tier === 'extreme',
                                                'text-slate-700': level.tier === 'minor'
                                            }"
                                            class="block font-mono text-xs font-bold"
                                        ></span>
                                        <span x-text="level.sigma" class="mt-0.5 block font-mono text-[11px] font-normal text-slate-500"></span>
                                    </th>

                                    <td class="whitespace-nowrap px-3 py-3 align-top">
                                        <div class="flex items-center gap-2">
                                            <span x-text="level.price_formatted" class="font-mono font-bold text-slate-900"></span>
                                            <button
                                                type="button"
                                                @click="copyText(level.raw_price, 'Harga ' + level.label)"
                                                :aria-label="'Salin harga level ' + level.label"
                                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-600 hover:border-teal-300 hover:text-teal-800 print:hidden"
                                            >
                                                <x-icon name="copy" class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </td>

                                    <td x-text="level.default_description" class="min-w-[13rem] px-4 py-3 align-top text-xs leading-relaxed text-slate-600"></td>

                                    <td class="min-w-[13rem] px-4 py-3 align-top">
                                        <label :for="'level-status-' + level.id" class="sr-only" x-text="'Perilaku harga level ' + level.label"></label>
                                        <select
                                            :id="'level-status-' + level.id"
                                            x-model="level.behavior_status"
                                            class="w-full rounded-xl border-slate-300 bg-white text-xs font-semibold text-slate-800 focus:border-teal-600 focus:ring-teal-600 print:hidden"
                                        >
                                            <template x-for="(meta, statusKey) in behaviorStatuses" :key="statusKey">
                                                <option :value="statusKey" :selected="level.behavior_status === statusKey" x-text="meta.label"></option>
                                            </template>
                                        </select>
                                        <div class="mt-1.5 flex items-center gap-1.5">
                                            <span
                                                :class="behaviorBadgeClass(level.behavior_status)"
                                                x-text="behaviorLabel(level.behavior_status)"
                                                class="inline-block rounded-md border px-2 py-0.5 text-[11px] font-semibold"
                                            ></span>
                                        </div>
                                    </td>

                                    <td class="min-w-[9rem] px-3 py-3 align-top">
                                        <label :for="'level-session-' + level.id" class="sr-only" x-text="'Sesi atau waktu untuk level ' + level.label"></label>
                                        <input
                                            :id="'level-session-' + level.id"
                                            type="text"
                                            list="em-detail-session-presets"
                                            maxlength="40"
                                            placeholder="Asia / London / NY"
                                            x-model="level.touched_session"
                                            class="w-full rounded-xl border-slate-300 bg-white text-xs text-slate-800 focus:border-teal-600 focus:ring-teal-600"
                                        >
                                    </td>

                                    <td class="min-w-[17rem] px-4 py-3 align-top">
                                        <label :for="'level-note-' + level.id" class="sr-only" x-text="'Catatan perilaku level ' + level.label"></label>
                                        <textarea
                                            :id="'level-note-' + level.id"
                                            rows="2"
                                            maxlength="1000"
                                            placeholder="Catat reaksi harga, candle pattern, atau volume di level ini..."
                                            x-model="level.behavior_note"
                                            class="w-full rounded-xl border-slate-300 bg-white text-xs leading-relaxed text-slate-800 focus:border-teal-600 focus:ring-teal-600"
                                        ></textarea>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right align-top print:hidden">
                                        <button
                                            type="button"
                                            @click="saveSingleLevel(level)"
                                            :disabled="savingLevelIds[level.id]"
                                            :class="isLevelDirty(level) ? 'ui-button--primary' : 'ui-button--secondary'"
                                            class="ui-button min-h-11 px-3 py-2 text-xs"
                                        >
                                            <span x-text="savingLevelIds[level.id] ? 'Menyimpan...' : (savedLevelIds[level.id] ? 'Tersimpan' : 'Simpan')"></span>
                                        </button>
                                        <p x-cloak x-show="isLevelDirty(level)" class="mt-1 text-[11px] font-medium text-amber-800">Belum disimpan</p>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <div x-cloak x-show="filteredLevels.length === 0" class="p-8 text-center text-sm text-slate-500">
                        <p>Tidak ada level yang cocok dengan filter saat ini.</p>
                        <button type="button" @click="searchQuery = ''; viewFilter = 'all'; statusFilter = 'all';" class="ui-button ui-button--secondary mt-3">Tampilkan Semua Level</button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50 p-4 print:hidden">
                    <p class="text-xs text-slate-600">
                        Menampilkan <strong x-text="filteredLevels.length"></strong> dari <strong x-text="levels.length"></strong> level.
                    </p>
                    <button
                        type="button"
                        @click="saveAllLevels()"
                        :disabled="!hasUnsavedLevels || savingAllLevels"
                        class="ui-button ui-button--primary"
                    >
                        <x-icon name="check" class="h-4 w-4" />
                        <span x-text="savingAllLevels ? 'Menyimpan...' : 'Simpan Semua Perubahan'"></span>
                    </button>
                </div>
            </section>
        </div>

        <div role="status" aria-live="polite" aria-atomic="true" class="pointer-events-none fixed bottom-5 left-4 right-4 z-50 sm:left-auto sm:max-w-sm print:hidden">
            <p x-cloak x-show="notice" x-transition x-text="notice" :class="noticeError ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'" class="rounded-xl border px-4 py-3 text-sm font-medium shadow-lg"></p>
        </div>
        <textarea x-ref="clipboard" aria-hidden="true" tabindex="-1" readonly class="fixed -left-[9999px] top-0 opacity-0"></textarea>
    </div>
</x-app-layout>
