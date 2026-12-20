<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold leading-tight text-slate-900">Dashboard</h1>
                <p class="mt-1 text-sm text-slate-500">Acuan emas harian, perbandingan Expected Move hingga 5 hari, dan penandaan area level potensial.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('trading-tool.expected-move.index') }}" class="ui-button ui-button--primary">
                    <x-icon name="calculator" class="h-4 w-4" />
                    <span>Kalkulator Expected Move</span>
                </a>
                <a href="{{ route('market-intelligence.index') }}" class="ui-button ui-button--secondary">
                    <x-icon name="globe" class="h-4 w-4" />
                    <span>Market Intelligence</span>
                </a>
                <a href="{{ route('trading-journals.index') }}" class="ui-button ui-button--secondary">
                    <x-icon name="journal" class="h-4 w-4" />
                    <span>Trading Journal</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div x-data="dashboardWorkspace" class="workspace-page">
        <script type="application/json" id="dashboard-bootstrap">@json($initialDashboardData)</script>

        <datalist id="dash-symbol-presets">
            @foreach (['XAU/USD', 'XAG/USD', 'EUR/USD', 'GBP/USD', 'USD/JPY', 'EUR/JPY', 'BTC/USD', 'NAS100'] as $preset)
                <option value="{{ $preset }}"></option>
            @endforeach
        </datalist>

        <div class="workspace-container space-y-6">
            @if (session('success'))
                <div class="form-status" role="status">
                    {{ session('success') }}
                </div>
            @endif

            {{-- SECTION 1: GVZ & DAILY OPEN EMAS --}}
            <section aria-labelledby="dash-gold-heading" class="workspace-panel-flush">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="dash-gold-heading" class="text-lg font-bold text-slate-900">Acuan Pasar Emas (XAU/USD)</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Data acuan harian Cboe GVZ dan harga pembukaan harian OANDA via TradingView.</p>
                    </div>
                    <a href="{{ route('market-intelligence.index') }}" class="text-xs font-semibold text-teal-800 underline-offset-4 hover:underline">
                        Lihat kalender &amp; berita pasar
                    </a>
                </div>

                <div class="grid divide-y divide-slate-200 lg:grid-cols-3 lg:divide-x lg:divide-y-0">
                    <article class="min-w-0 px-5 py-4 sm:px-6">
                        <h3 class="text-sm font-bold text-slate-900">GVZ <span class="font-medium text-slate-500">· Volatilitas emas</span></h3>
                        @if ($quote = $gold['gvz']['quote'])
                            <p class="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900">{{ number_format($quote['value'], 2, ',', '.') }}%</p>
                            <p class="mt-1 text-xs text-slate-600">
                                Penutupan <time datetime="{{ $quote['as_of']->toDateString() }}">{{ $quote['as_of']->locale('id')->translatedFormat('j M Y') }}</time>
                            </p>
                            @if ($gold['gvz']['stale'])
                                <p class="mt-1 text-xs font-semibold text-amber-800">Data tersimpan · pembaruan gagal</p>
                            @endif
                        @else
                            <p class="my-2 text-sm font-medium text-slate-600">GVZ belum tersedia</p>
                        @endif
                        <p class="mt-3 text-xs leading-relaxed text-slate-500">
                            <a class="font-semibold text-teal-800 underline" href="https://www.cboe.com/tradable_products/vix/vix_historical_data/" target="_blank" rel="noopener noreferrer">Cboe</a> · Volatilitas tersirat 30 hari opsi GLD (tahunan).
                        </p>
                    </article>

                    <article class="min-w-0 px-5 py-4 sm:px-6">
                        <h3 class="text-sm font-bold text-slate-900">Daily Open XAU/USD</h3>
                        @if ($quote = $gold['open']['quote'])
                            @php($openedAt = $quote['as_of']->setTimezone($timezone)->locale('id'))
                            <p class="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900">{{ number_format($quote['value'], 3, ',', '.') }} <span class="font-sans text-sm font-medium text-slate-500">USD/oz</span></p>
                            <p class="mt-1 text-xs text-slate-600">
                                Awal candle <time datetime="{{ $openedAt->toIso8601String() }}">{{ $openedAt->translatedFormat('j M Y · H:i T') }}</time>
                            </p>
                            @if ($gold['open']['stale'])
                                <p class="mt-1 text-xs font-semibold text-amber-800">Data tersimpan · pembaruan gagal</p>
                            @endif
                        @else
                            <p class="my-2 text-sm font-medium text-slate-600">Daily open belum tersedia</p>
                        @endif
                        <p class="mt-3 text-xs leading-relaxed text-slate-500">
                            <a class="font-semibold text-teal-800 underline" href="https://www.tradingview.com/chart/?symbol=OANDA%3AXAUUSD" target="_blank" rel="noopener noreferrer">OANDA via TradingView</a> · Bisa berbeda tipis dengan feed broker Anda.
                        </p>
                    </article>

                    <article class="min-w-0 bg-slate-50/70 px-5 py-4 sm:px-6">
                        <h3 class="text-sm font-bold text-slate-900">Referensi 1σ Harian XAU/USD</h3>
                        @if ($goldReference)
                            <p class="mt-2 font-mono text-2xl font-bold tabular-nums text-teal-800">±{{ $goldReference['expected_move_formatted'] }}</p>
                            <dl class="mt-2 space-y-1 text-xs text-slate-600">
                                <div class="flex justify-between gap-2">
                                    <dt>Rentang ±1σ</dt>
                                    <dd class="font-mono font-semibold text-slate-900">{{ $goldReference['lower1_formatted'] }} – {{ $goldReference['upper1_formatted'] }}</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt>1 Interval (12,5%)</dt>
                                    <dd class="font-mono font-semibold text-slate-900">{{ $goldReference['interval_formatted'] }}</dd>
                                </div>
                            </dl>
                        @else
                            <p class="my-2 text-sm text-slate-600">Menunggu GVZ dan Daily Open tersedia bersamaan.</p>
                        @endif
                        <div class="mt-3">
                            <a href="{{ route('trading-tool.expected-move.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-teal-800 underline-offset-4 hover:underline">
                                <span>Hitung &amp; simpan snapshot di kalkulator</span>
                                <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                            </a>
                        </div>
                    </article>
                </div>
            </section>

            {{-- SECTION 2: 5-DAY EXPECTED MOVE COMPARISON (MANUAL PICKER + SEARCH) --}}
            <section aria-labelledby="dash-compare-heading" class="workspace-panel space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 id="dash-compare-heading" class="text-lg font-bold text-slate-900">Perbandingan Level Expected Move (Maksimal 5 Hari)</h2>
                        <p class="mt-1 text-sm text-slate-500">Cari dan pilih hingga 5 snapshot tersimpan secara manual untuk membandingkan pergeseran level serta konfluensi harga.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-xs font-semibold text-slate-700" x-text="selectedSnapshotIds.length + ' / ' + maxSlots + ' dipilih'"></span>
                        <button type="button" @click="pickerOpen = !pickerOpen" :aria-expanded="pickerOpen" class="ui-button ui-button--secondary">
                            <x-icon name="search" class="h-4 w-4" />
                            <span x-text="pickerOpen ? 'Tutup Pencarian Snapshot' : 'Cari &amp; Pilih Snapshot'"></span>
                        </button>
                        <button type="button" x-cloak x-show="selectedSnapshotIds.length > 0" @click="clearAllSlots()" class="ui-button ui-button--secondary">
                            Kosongkan
                        </button>
                    </div>
                </div>

                {{-- SEARCHABLE SNAPSHOT PICKER --}}
                <div x-cloak x-show="pickerOpen" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                        <div class="md:col-span-7">
                            <label for="dash-snapshot-search" class="block text-xs font-semibold text-slate-700">Cari snapshot untuk dibandingkan</label>
                            <div class="relative mt-1.5">
                                <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                    <x-icon name="search" class="h-4 w-4" />
                                </span>
                                <input
                                    id="dash-snapshot-search"
                                    x-model="searchQuery"
                                    @input="queueSnapshotSearch()"
                                    type="search"
                                    placeholder="Cari judul, simbol, tanggal, harga anchor, atau catatan level..."
                                    class="form-input w-full pl-9 text-sm"
                                >
                            </div>
                        </div>

                        <div class="md:col-span-3">
                            <label for="dash-snapshot-symbol" class="block text-xs font-semibold text-slate-700">Filter simbol</label>
                            <select id="dash-snapshot-symbol" x-model="symbolFilter" @change="fetchPickerSnapshots()" class="form-input mt-1.5 w-full text-sm">
                                <option value="all">Semua simbol</option>
                                <template x-for="sym in availableSymbols" :key="sym">
                                    <option :value="sym" x-text="sym"></option>
                                </template>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <button type="button" @click="fetchPickerSnapshots()" class="ui-button ui-button--secondary w-full">
                                <x-icon name="refresh" class="h-4 w-4" />
                                <span>Muat Ulang</span>
                            </button>
                        </div>
                    </div>

                    <p x-cloak x-show="pickerError" x-text="pickerError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"></p>

                    <div x-cloak x-show="searchingSnapshots" class="rounded-xl border border-slate-200 bg-white p-4 text-center text-xs text-slate-600">
                        Mencari snapshot tersimpan...
                    </div>

                    <div x-cloak x-show="!searchingSnapshots && pickerSnapshots.length === 0" class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-600">
                        <p>Tidak ada snapshot yang cocok. Buat dan simpan level terlebih dahulu di kalkulator Expected Move.</p>
                        <a href="{{ route('trading-tool.expected-move.index') }}" class="ui-button ui-button--primary mt-3">Buka Kalkulator Expected Move</a>
                    </div>

                    <div x-cloak x-show="!searchingSnapshots && pickerSnapshots.length > 0" class="grid max-h-80 grid-cols-1 gap-2.5 overflow-y-auto pr-1 md:grid-cols-2 xl:grid-cols-3">
                        <template x-for="snap in pickerSnapshots" :key="snap.id">
                            <div
                                :class="isSnapshotSelected(snap.id) ? 'border-teal-600 bg-teal-50/70' : 'border-slate-200 bg-white hover:border-slate-300'"
                                class="flex items-start justify-between gap-3 rounded-xl border p-3 transition-colors"
                            >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-slate-900" x-text="snap.title"></p>
                                    <p class="mt-0.5 text-xs text-slate-600">
                                        <span class="font-mono font-semibold text-slate-800" x-text="snap.symbol"></span>
                                        <span x-show="snap.session_date_display" x-text="' · ' + snap.session_date_display"></span>
                                        <span x-show="!snap.session_date_display" x-text="' · ' + snap.created_at_display"></span>
                                    </p>
                                    <p class="mt-1 font-mono text-xs text-slate-600">
                                        Anchor <span class="font-semibold text-slate-900" x-text="snap.spot_formatted"></span> · IV <span x-text="snap.iv_formatted + '%'"></span>
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    @click="toggleSnapshotSelection(snap)"
                                    :disabled="!isSnapshotSelected(snap.id) && selectedSnapshotIds.length >= maxSlots"
                                    :aria-pressed="isSnapshotSelected(snap.id)"
                                    :class="isSnapshotSelected(snap.id) ? 'ui-button--primary' : 'ui-button--secondary'"
                                    class="ui-button shrink-0 px-3 py-2 text-xs"
                                    x-text="isSnapshotSelected(snap.id) ? 'Dipilih (' + selectedSlotLabel(snap.id) + ')' : '+ Pilih'"
                                ></button>
                            </div>
                        </template>
                    </div>
                </div>

                <p x-cloak x-show="comparisonError" x-text="comparisonError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"></p>

                {{-- SELECTED SLOTS SUMMARY --}}
                <div x-cloak x-show="comparison.slots.length === 0" class="empty-state">
                    <span class="empty-state-icon"><x-icon name="layers" /></span>
                    <h3>Belum ada snapshot dipilih</h3>
                    <p>Gunakan kotak pencarian di atas untuk memilih hingga 5 snapshot Expected Move yang ingin dibandingkan antarhari.</p>
                </div>

                <div x-cloak x-show="comparison.slots.length > 0" class="space-y-5">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                        <template x-for="(slot, idx) in comparison.slots" :key="slot.id">
                            <article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="rounded-md bg-slate-900 px-2 py-0.5 font-mono text-xs font-bold text-white" x-text="slot.slot_label"></span>
                                        <span :class="slot.market_bias_badge_class" x-text="slot.market_bias_label" class="rounded-md border px-2 py-0.5 text-[11px] font-semibold"></span>
                                    </div>
                                    <a :href="slot.show_url" class="block truncate text-sm font-bold text-slate-900 underline-offset-4 hover:text-teal-800 hover:underline" x-text="slot.title"></a>
                                    <p class="text-xs text-slate-600">
                                        <span class="font-mono font-semibold text-slate-800" x-text="slot.symbol"></span>
                                        <span x-text="' · ' + (slot.session_date_display || slot.created_at_display)"></span>
                                    </p>
                                    <dl class="grid grid-cols-2 gap-1.5 pt-1 text-xs">
                                        <div class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5">
                                            <dt class="text-[10px] text-slate-500">Anchor</dt>
                                            <dd class="font-mono font-bold text-slate-900" x-text="slot.spot_formatted"></dd>
                                        </div>
                                        <div class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5">
                                            <dt class="text-[10px] text-slate-500">1σ / IV</dt>
                                            <dd class="font-mono font-bold text-teal-800" x-text="'±' + slot.expected_move_formatted"></dd>
                                        </div>
                                    </dl>
                                </div>

                                <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-200 pt-2.5">
                                    <div class="flex gap-2">
                                        <button type="button" @click="moveSlot(idx, -1)" :disabled="idx === 0" :aria-label="'Geser ' + slot.slot_label + ' ke kiri'" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-2 text-slate-700 hover:bg-slate-100 disabled:opacity-40"><x-icon name="arrow-left" class="h-4 w-4" /></button>
                                        <button type="button" @click="moveSlot(idx, 1)" :disabled="idx === comparison.slots.length - 1" :aria-label="'Geser ' + slot.slot_label + ' ke kanan'" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-2 text-slate-700 hover:bg-slate-100 disabled:opacity-40"><x-icon name="arrow-right" class="h-4 w-4" /></button>
                                    </div>
                                    <button type="button" @click="removeSlot(slot.id)" :aria-label="'Hapus ' + slot.title + ' dari perbandingan'" class="inline-flex min-h-11 items-center rounded-lg border border-red-200 bg-white px-2.5 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                </div>
                            </article>
                        </template>
                    </div>

                    <div x-cloak x-show="comparison.is_mixed_symbol" role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">
                        Snapshot yang dipilih memiliki simbol berbeda (<span class="font-mono font-semibold" x-text="comparison.symbols.join(', ')"></span>). Selisih harga antar kolom dan deteksi konfluensi hanya dihitung ketika seluruh slot memakai instrumen yang sama.
                    </div>

                    {{-- CONFLUENCE & NON-CONFLUENCE ZONES ACROSS SELECTED DAYS --}}
                    <div x-cloak x-show="comparison.slots.length >= 2 && !comparison.is_mixed_symbol" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    <span x-text="confluenceTab === 'confluence' ? 'Area Konfluensi Lintas Hari' : 'Area Non-Konfluensi Lintas Hari'"></span>
                                    (<span x-text="comparison.primary_symbol"></span>)
                                </h3>
                                <p x-show="confluenceTab === 'confluence'" class="mt-0.5 text-xs text-slate-600">Level dari minimal 2 snapshot berbeda yang berdekatan dalam batas toleransi harga.</p>
                                <p x-show="confluenceTab === 'non_confluence'" class="mt-0.5 text-xs text-slate-600">Level yang tidak bertemu level snapshot lain dalam batas toleransi harga (area terisolasi).</p>
                            </div>
                            <div class="flex flex-wrap items-end gap-2">
                                <div>
                                    <label for="dash-confluence-sort" class="block text-[11px] font-semibold text-slate-600">Urutkan</label>
                                    <select id="dash-confluence-sort" x-model="confluenceSort" class="form-input mt-1 w-52 text-xs">
                                        <option value="price_desc">Harga Tertinggi &rarr; Terendah</option>
                                        <option value="price_asc">Harga Terendah &rarr; Tertinggi</option>
                                        <option value="priority">Prioritas Utama</option>
                                    </select>
                                </div>
                                <form @submit.prevent="applyTolerance()" class="flex flex-wrap items-end gap-2">
                                    <div>
                                        <label for="dash-tolerance" class="block text-[11px] font-semibold text-slate-600">Toleransi jarak harga</label>
                                        <input id="dash-tolerance" x-model="toleranceInput" type="number" step="any" min="0.00001" class="form-input mt-1 w-32 font-mono text-xs">
                                    </div>
                                    <button type="submit" :disabled="loadingComparison" class="ui-button ui-button--secondary text-xs">Perbarui</button>
                                </form>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Mode deteksi konfluensi">
                                <button
                                    id="tab-confluence"
                                    type="button"
                                    role="tab"
                                    aria-controls="panel-confluence"
                                    :aria-selected="confluenceTab === 'confluence'"
                                    @click="confluenceTab = 'confluence'"
                                    :class="confluenceTab === 'confluence' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors"
                                >
                                    <span>Konfluensi (Bertemu)</span>
                                    <span
                                        :class="confluenceTab === 'confluence' ? 'bg-teal-800 text-teal-100' : 'bg-slate-100 text-slate-700'"
                                        class="rounded-md px-1.5 py-0.5 font-mono text-[11px] tabular-nums"
                                        x-text="sortedConfluences.length"
                                    ></span>
                                </button>
                                <button
                                    id="tab-non-confluence"
                                    type="button"
                                    role="tab"
                                    aria-controls="panel-non-confluence"
                                    :aria-selected="confluenceTab === 'non_confluence'"
                                    @click="confluenceTab = 'non_confluence'"
                                    :class="confluenceTab === 'non_confluence' ? 'border-amber-700 bg-amber-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors"
                                >
                                    <span>Non-Konfluensi (Tidak Bertemu)</span>
                                    <span
                                        :class="confluenceTab === 'non_confluence' ? 'bg-amber-800 text-amber-100' : 'bg-slate-100 text-slate-700'"
                                        class="rounded-md px-1.5 py-0.5 font-mono text-[11px] tabular-nums"
                                        x-text="filteredNonConfluences.length"
                                    ></span>
                                </button>
                            </div>

                            <label x-show="confluenceTab === 'non_confluence'" for="dash-non-confluence-key" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                <input id="dash-non-confluence-key" x-model="nonConfluenceKeyOnly" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600">
                                <span>Hanya Key Level (Anchor/Utama/Reaksi)</span>
                            </label>
                        </div>

                        <div id="panel-confluence" role="tabpanel" aria-labelledby="tab-confluence" x-show="confluenceTab === 'confluence'">
                            <p x-show="sortedConfluences.length === 0" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600">
                                Belum ada level yang bertemu dalam toleransi <span class="font-mono font-semibold" x-text="comparison.effective_tolerance"></span>. Anda bisa memperbesar toleransi atau menandai area manual dari tabel di bawah.
                            </p>

                            <div x-show="sortedConfluences.length > 0" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                                <template x-for="cluster in sortedConfluences" :key="cluster.key">
                                    <article class="flex flex-col justify-between rounded-xl border border-teal-200 bg-white p-3.5">
                                        <div>
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="font-mono text-sm font-bold tabular-nums text-slate-900" x-text="cluster.range_formatted"></span>
                                                <span class="rounded-md border border-teal-200 bg-teal-50 px-2 py-0.5 text-[11px] font-semibold text-teal-800" x-text="cluster.snapshot_count + ' Hari Bertemu'"></span>
                                            </div>
                                            <p class="mt-1.5 text-xs leading-relaxed text-slate-600" x-text="cluster.summary"></p>
                                        </div>
                                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5">
                                            <span class="font-mono text-[11px] tabular-nums text-slate-500" x-text="'Rentang: ' + cluster.span_formatted"></span>
                                            <button type="button" @click="markAreaFromConfluence(cluster)" class="ui-button ui-button--primary min-h-11 px-3 py-1.5 text-xs">
                                                Tandai Area
                                            </button>
                                        </div>
                                    </article>
                                </template>
                            </div>
                        </div>

                        <div id="panel-non-confluence" role="tabpanel" aria-labelledby="tab-non-confluence" x-show="confluenceTab === 'non_confluence'">
                            <p x-show="filteredNonConfluences.length === 0" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600">
                                Tidak ada level terisolasi yang melampaui toleransi <span class="font-mono font-semibold" x-text="comparison.effective_tolerance"></span><span x-show="nonConfluenceKeyOnly"> pada filter Key Level</span>. Kecilkan toleransi atau matikan filter Key Level untuk melihat level lain.
                            </p>

                            <div x-show="filteredNonConfluences.length > 0" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                                <template x-for="item in filteredNonConfluences" :key="item.key">
                                    <article class="flex flex-col justify-between rounded-xl border border-amber-200 bg-white p-3.5">
                                        <div>
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="font-mono text-sm font-bold tabular-nums text-slate-900" x-text="item.price_formatted"></span>
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span
                                                        :class="{
                                                            'border-amber-200 bg-amber-50 text-amber-800': item.tier === 'anchor',
                                                            'border-teal-200 bg-teal-50 text-teal-800': item.tier === 'major',
                                                            'border-sky-200 bg-sky-50 text-sky-700': item.tier === 'reaction',
                                                            'border-rose-200 bg-rose-50 text-rose-700': item.tier === 'extreme',
                                                            'border-slate-200 bg-slate-100 text-slate-600': item.tier === 'minor'
                                                        }"
                                                        class="rounded-md border px-2 py-0.5 text-[11px] font-semibold"
                                                        x-text="item.tier_label"
                                                    ></span>
                                                    <span class="rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-amber-800" x-text="item.slot_label + ' · ' + item.label"></span>
                                                </div>
                                            </div>
                                            <p class="mt-1.5 text-xs font-medium text-slate-700" x-text="item.date_label + ' · ' + item.snapshot_title"></p>
                                            <p class="mt-1 text-xs leading-relaxed text-slate-600">
                                                Level lain terdekat: <span class="font-mono text-slate-800" x-text="item.nearest_summary"></span>
                                            </p>
                                        </div>
                                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5">
                                            <span class="font-mono text-[11px] font-semibold tabular-nums text-amber-800" x-text="'Jarak: ' + item.nearest_distance_formatted"></span>
                                            <button type="button" @click="markAreaFromNonConfluence(item)" class="ui-button ui-button--primary min-h-11 px-3 py-1.5 text-xs">
                                                Tandai Area
                                            </button>
                                        </div>
                                    </article>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- COMPARISON TABLE --}}
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap gap-2" role="group" aria-label="Filter level grid perbandingan">
                                <button type="button" @click="gridFilter = 'all'" :aria-pressed="gridFilter === 'all'" :class="gridFilter === 'all' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'" class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold">Semua Grid (±200%)</button>
                                <button type="button" @click="gridFilter = 'core'" :aria-pressed="gridFilter === 'core'" :class="gridFilter === 'core' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'" class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold">Zona Inti (±100%)</button>
                                <button type="button" @click="gridFilter = 'key'" :aria-pressed="gridFilter === 'key'" :class="gridFilter === 'key' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'" class="min-h-11 rounded-xl border px-3 py-2 text-xs font-semibold">Utama &amp; Reaksi</button>
                            </div>
                            <button type="button" @click="openCreateAreaModal()" class="ui-button ui-button--secondary">
                                <x-icon name="plus" class="h-4 w-4" />
                                <span>Tambah Area Manual</span>
                            </button>
                        </div>

                        <div class="overflow-hidden rounded-2xl border border-slate-200">
                            <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel perbandingan level Expected Move hingga 5 hari">
                                <table class="w-full border-collapse text-left text-sm">
                                    <thead class="border-b border-slate-200 bg-slate-50 text-xs text-slate-600">
                                        <tr>
                                            <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Grid %</th>
                                            <template x-for="slot in comparison.slots" :key="slot.id">
                                                <th scope="col" class="min-w-[10.5rem] whitespace-nowrap px-4 py-3 font-semibold">
                                                    <span x-text="slot.slot_label + ' · ' + slot.symbol"></span>
                                                    <span class="block text-[11px] font-normal text-slate-500" x-text="slot.session_date_display || slot.created_at_display"></span>
                                                </th>
                                            </template>
                                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right font-semibold">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <template x-for="row in filteredComparisonRows" :key="row.pct">
                                            <tr :class="{
                                                'bg-amber-50/70': row.tier === 'anchor',
                                                'bg-indigo-50/40': row.tier === 'major',
                                                'bg-sky-50/40': row.tier === 'reaction',
                                                'bg-rose-50/30': row.tier === 'extreme'
                                            }">
                                                <th scope="row" class="whitespace-nowrap px-4 py-3 align-top">
                                                    <span
                                                        x-text="row.label"
                                                        :class="{
                                                            'text-amber-800': row.tier === 'anchor',
                                                            'text-indigo-700': row.tier === 'major',
                                                            'text-sky-700': row.tier === 'reaction',
                                                            'text-rose-700': row.tier === 'extreme',
                                                            'text-slate-700': row.tier === 'minor'
                                                        }"
                                                        class="block font-mono text-xs font-bold"
                                                    ></span>
                                                    <span x-text="row.sigma" class="block font-mono text-[11px] font-normal text-slate-500"></span>
                                                </th>

                                                <template x-for="(cell, cellIdx) in row.cells" :key="cellIdx">
                                                    <td
                                                        class="px-4 py-3 align-top"
                                                        :class="cellHasPotentialArea(cellIdx, cell) ? 'ring-1 ring-inset ring-teal-300 bg-teal-50/60' : ''"
                                                    >
                                                        <template x-if="!cell">
                                                            <span class="font-mono text-xs text-slate-400">—</span>
                                                        </template>
                                                        <template x-if="cell">
                                                            <div class="space-y-1">
                                                                <div class="flex items-baseline gap-2">
                                                                    <button
                                                                        type="button"
                                                                        @click="copyText(cell.raw_price, comparison.slots[cellIdx].slot_label + ' ' + row.label)"
                                                                        class="font-mono text-sm font-bold text-slate-900 hover:text-teal-800 hover:underline"
                                                                        x-text="cell.price_formatted"
                                                                    ></button>
                                                                    <span
                                                                        x-show="cell.delta_formatted && cell.delta_formatted !== '0'"
                                                                        x-text="cell.delta_formatted"
                                                                        :class="cell.delta > 0 ? 'text-emerald-700' : 'text-rose-700'"
                                                                        class="font-mono text-[11px] font-semibold"
                                                                    ></span>
                                                                </div>
                                                                <div class="flex flex-wrap gap-1">
                                                                    <span
                                                                        x-show="cell.is_recorded"
                                                                        :class="cell.behavior_badge_class"
                                                                        x-text="cell.behavior_label"
                                                                        class="rounded border px-1.5 py-0.5 text-[10px] font-semibold"
                                                                    ></span>
                                                                    <span
                                                                        x-show="cellHasPotentialArea(cellIdx, cell)"
                                                                        class="rounded border border-teal-300 bg-teal-100 px-1.5 py-0.5 text-[10px] font-semibold text-teal-900"
                                                                    >Area Potensial</span>
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </td>
                                                </template>

                                                <td class="whitespace-nowrap px-4 py-2 text-right align-top">
                                                    <button type="button" @click="markAreaFromRow(row)" class="ui-button ui-button--secondary min-h-11 px-3 py-1.5 text-xs">
                                                        + Area
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- SECTION 3: POTENTIAL LEVEL AREAS --}}
            <section aria-labelledby="dash-areas-heading" class="workspace-panel space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 id="dash-areas-heading" class="text-lg font-bold text-slate-900">Area Level Potensial</h2>
                        <p class="mt-1 text-sm text-slate-500">Tandai rentang area reaksi yang dipantau dan perbarui statusnya seiring pergerakan harga.</p>
                    </div>
                    <button type="button" @click="openCreateAreaModal()" class="ui-button ui-button--primary">
                        <x-icon name="plus" class="h-4 w-4" />
                        <span>Tandai Area Baru</span>
                    </button>
                </div>

                <div class="flex flex-wrap gap-2" role="group" aria-label="Filter status area potensial">
                    <button type="button" @click="areaStatusFilter = 'all'" :aria-pressed="areaStatusFilter === 'all'" :class="areaStatusFilter === 'all' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'" class="min-h-11 rounded-xl border px-3.5 py-2 text-xs font-semibold">
                        Semua (<span x-text="areaCounts.all"></span>)
                    </button>
                    <button type="button" @click="areaStatusFilter = 'active'" :aria-pressed="areaStatusFilter === 'active'" :class="areaStatusFilter === 'active' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'" class="min-h-11 rounded-xl border px-3.5 py-2 text-xs font-semibold">
                        Aktif (<span x-text="areaCounts.active"></span>)
                    </button>
                    <button type="button" @click="areaStatusFilter = 'triggered'" :aria-pressed="areaStatusFilter === 'triggered'" :class="areaStatusFilter === 'triggered' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'" class="min-h-11 rounded-xl border px-3.5 py-2 text-xs font-semibold">
                        Tersentuh (<span x-text="areaCounts.triggered"></span>)
                    </button>
                    <button type="button" @click="areaStatusFilter = 'invalidated'" :aria-pressed="areaStatusFilter === 'invalidated'" :class="areaStatusFilter === 'invalidated' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'" class="min-h-11 rounded-xl border px-3.5 py-2 text-xs font-semibold">
                        Batal (<span x-text="areaCounts.invalidated"></span>)
                    </button>
                </div>

                <div x-cloak x-show="filteredAreas.length === 0" class="empty-state">
                    <span class="empty-state-icon"><x-icon name="target" /></span>
                    <h3 x-text="areaStatusFilter === 'all' ? 'Belum ada area level potensial' : 'Tidak ada area dengan status ini'"></h3>
                    <p x-text="areaStatusFilter === 'all' ? 'Tandai area harga dari hasil konfluensi perbandingan atau tambah area pantauan secara manual.' : 'Pilih filter status lain atau tambahkan area potensial baru.'"></p>
                    <button type="button" @click="openCreateAreaModal()" class="ui-button ui-button--primary mt-4">Tandai Area Baru</button>
                </div>

                <div x-cloak x-show="filteredAreas.length > 0" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <template x-for="area in filteredAreas" :key="area.id">
                        <article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="text-base font-bold text-slate-900" x-text="area.title"></h3>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            <span class="font-mono font-semibold text-slate-800" x-text="area.symbol"></span>
                                            <span> · Ditandai <span x-text="area.created_at_display"></span></span>
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <span :class="area.zone_type_badge_class" x-text="area.zone_type_label" class="rounded-lg border px-2.5 py-1 text-xs font-semibold"></span>
                                        <span :class="area.status_badge_class" x-text="area.status_label" class="rounded-lg border px-2.5 py-1 text-xs font-semibold"></span>
                                    </div>
                                </div>

                                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                                    <p class="text-[11px] font-medium text-slate-500">Rentang Area Harga</p>
                                    <p class="mt-0.5 font-mono text-lg font-bold text-slate-900" x-text="area.range_formatted"></p>
                                    <p x-show="area.source_summary" x-text="area.source_summary" class="mt-1 text-xs text-slate-500"></p>
                                </div>

                                <p x-show="area.notes" x-text="area.notes" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-slate-600"></p>

                                <div class="flex flex-wrap items-center gap-2" role="group" :aria-label="'Ubah status ' + area.title">
                                    <span class="text-xs font-semibold text-slate-600">Status:</span>
                                    <template x-for="(meta, statusKey) in areaStatuses" :key="statusKey">
                                        <button
                                            type="button"
                                            @click="updateAreaStatus(area, statusKey)"
                                            :disabled="updatingAreaIds[area.id]"
                                            :aria-pressed="area.status === statusKey"
                                            :class="area.status === statusKey ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                                            class="min-h-11 rounded-lg border px-3 py-1.5 text-xs font-semibold transition-colors"
                                            x-text="meta.label"
                                        ></button>
                                    </template>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                                <button type="button" @click="openEditAreaModal(area)" class="ui-button ui-button--secondary">Edit</button>
                                <button type="button" @click="copyText(area.range_raw, area.title)" class="ui-button ui-button--secondary">
                                    <x-icon name="copy" class="h-4 w-4" />
                                    <span>Salin</span>
                                </button>
                                <a :href="area.journal_url" class="ui-button ui-button--secondary">
                                    <x-icon name="journal" class="h-4 w-4 text-teal-700" />
                                    <span>Catat di Jurnal</span>
                                </a>
                                <button type="button" @click="confirmDeleteArea(area)" class="ui-button ui-button--secondary ml-auto border-red-200 text-red-700 hover:bg-red-50">
                                    Hapus
                                </button>
                            </div>
                        </article>
                    </template>
                </div>
            </section>
        </div>

        {{-- CREATE / EDIT POTENTIAL AREA MODAL --}}
        <x-modal name="dashboard-potential-area" focusable maxWidth="lg">
            <form @submit.prevent="submitAreaForm()" class="space-y-5 p-6" novalidate>
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-bold text-slate-900" x-text="areaFormMode === 'edit' ? 'Edit Area Level Potensial' : 'Tandai Area Level Potensial'"></h2>
                    <p class="mt-1 text-sm text-slate-500">Simpan rentang harga bawah hingga atas sebagai area pantauan reaksi pasar.</p>
                </div>

                <div x-cloak x-show="areaError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" x-text="areaError"></div>

                <div class="space-y-4">
                    <div>
                        <label for="area-title" class="form-label">Nama Area</label>
                        <input id="area-title" x-model="areaForm.title" type="text" maxlength="120" required placeholder="Contoh: Konfluensi Supply 3840–3848" aria-describedby="area-title-error" :aria-invalid="!!areaFieldErrors.title" class="form-input mt-1.5 w-full">
                        <p id="area-title-error" x-cloak x-show="areaFieldErrors.title" x-text="areaFieldErrors.title" class="mt-1.5 text-xs font-medium text-red-700"></p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="area-symbol" class="form-label">Simbol</label>
                            <input id="area-symbol" x-model="areaForm.symbol" type="text" list="dash-symbol-presets" maxlength="30" required aria-describedby="area-symbol-error" :aria-invalid="!!areaFieldErrors.symbol" class="form-input mt-1.5 w-full font-mono uppercase">
                            <p id="area-symbol-error" x-cloak x-show="areaFieldErrors.symbol" x-text="areaFieldErrors.symbol" class="mt-1.5 text-xs font-medium text-red-700"></p>
                        </div>
                        <div>
                            <label for="area-zone-type" class="form-label">Jenis Area</label>
                            <select id="area-zone-type" x-model="areaForm.zone_type" class="form-input mt-1.5 w-full">
                                <template x-for="(meta, typeKey) in zoneTypes" :key="typeKey">
                                    <option :value="typeKey" x-text="meta.label"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label for="area-status" class="form-label">Status</label>
                            <select id="area-status" x-model="areaForm.status" class="form-input mt-1.5 w-full">
                                <template x-for="(meta, statusKey) in areaStatuses" :key="statusKey">
                                    <option :value="statusKey" x-text="meta.label"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="area-price-low" class="form-label">Harga Bawah</label>
                            <input id="area-price-low" x-model="areaForm.price_low" type="number" inputmode="decimal" min="0" step="any" required aria-describedby="area-price-low-error" :aria-invalid="!!areaFieldErrors.price_low" class="form-input mt-1.5 w-full font-mono">
                            <p id="area-price-low-error" x-cloak x-show="areaFieldErrors.price_low" x-text="areaFieldErrors.price_low" class="mt-1.5 text-xs font-medium text-red-700"></p>
                        </div>
                        <div>
                            <label for="area-price-high" class="form-label">Harga Atas</label>
                            <input id="area-price-high" x-model="areaForm.price_high" type="number" inputmode="decimal" min="0" step="any" required aria-describedby="area-price-high-error" :aria-invalid="!!areaFieldErrors.price_high" class="form-input mt-1.5 w-full font-mono">
                            <p id="area-price-high-error" x-cloak x-show="areaFieldErrors.price_high" x-text="areaFieldErrors.price_high" class="mt-1.5 text-xs font-medium text-red-700"></p>
                        </div>
                        <div>
                            <label for="area-decimals" class="form-label">Desimal</label>
                            <select id="area-decimals" x-model.number="areaForm.decimals" class="form-input mt-1.5 w-full font-mono">
                                <option value="2">2 Desimal</option>
                                <option value="3">3 Desimal</option>
                                <option value="4">4 Desimal</option>
                                <option value="5">5 Desimal</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="area-source" class="form-label">Sumber Referensi <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input id="area-source" x-model="areaForm.source_summary" type="text" maxlength="160" placeholder="Contoh: H1 +100% · H2 +62.5% · H3 +25%" class="form-input mt-1.5 w-full">
                    </div>

                    <div>
                        <label for="area-notes" class="form-label">Catatan Rencana <span class="font-normal text-slate-500">(opsional)</span></label>
                        <textarea id="area-notes" x-model="areaForm.notes" rows="3" maxlength="2000" placeholder="Tunggu konfirmasi rejection M15 atau sweep di London/New York..." class="form-input mt-1.5 w-full"></textarea>
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" @click="$dispatch('close-modal', 'dashboard-potential-area')" class="ui-button ui-button--secondary">Batal</button>
                    <button type="submit" :disabled="savingArea" class="ui-button ui-button--primary">
                        <x-icon name="check" class="h-4 w-4" />
                        <span x-text="savingArea ? 'Menyimpan...' : (areaFormMode === 'edit' ? 'Simpan Perubahan' : 'Simpan Area')"></span>
                    </button>
                </div>
            </form>
        </x-modal>

        {{-- DELETE AREA MODAL --}}
        <x-modal name="delete-potential-area" focusable maxWidth="md">
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-bold text-slate-900">Hapus area potensial?</h2>
                <p class="text-sm text-slate-600">
                    Area <strong x-text="areaPendingDelete?.title" class="text-slate-900"></strong> akan dihapus permanen dari daftar pantauan dashboard.
                </p>
                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" @click="$dispatch('close-modal', 'delete-potential-area')" class="ui-button ui-button--secondary">Batal</button>
                    <button type="button" @click="deleteConfirmedArea()" :disabled="deletingAreaId !== null" class="ui-button ui-button--danger">
                        <span x-text="deletingAreaId !== null ? 'Menghapus...' : 'Hapus Area'"></span>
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
