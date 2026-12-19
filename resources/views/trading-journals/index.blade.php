<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold leading-tight text-gray-800">Trading Journal</h1>
                <p class="mt-1 text-sm text-gray-500">Catat rencana, kelola posisi berjalan, dan evaluasi hasil trading secara otomatis.</p>
            </div>
        </div>
    </x-slot>

    <div x-data="tradingJournalQuickClose" class="workspace-page journal-page">
        <div class="workspace-container space-y-6">
            @if (session('success'))
                <div class="form-status" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div x-data x-init="$el.focus()" tabindex="-1" role="alert" class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-bold">Periksa kembali input Anda:</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ANALYTICS KPI BAR --}}
            <section aria-labelledby="journal-analytics-heading" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="journal-analytics-heading" class="text-sm font-bold uppercase tracking-wider text-slate-600">
                        Ringkasan Performa {{ $hasActiveFilters ? '(Sesuai Filter)' : '' }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        <span>{{ $summary['closed_count'] }} selesai</span> ·
                        <span>{{ $summary['open_count'] }} berjalan</span> ·
                        <span>{{ $summary['plan_count'] }} rencana</span>
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="workspace-panel">
                        <p class="text-xs font-semibold text-slate-500">Net P&amp;L</p>
                        @php
                            $pnlValue = $summary['net_pnl'];
                            $pnlSign = $pnlValue > 0 ? '+' : ($pnlValue < 0 ? '−' : '');
                        @endphp
                        <p class="mt-2 font-mono text-2xl font-bold {{ $pnlValue > 0 ? 'text-emerald-700' : ($pnlValue < 0 ? 'text-rose-700' : 'text-slate-900') }}">
                            {{ $summary['closed_count'] > 0 ? $pnlSign.'$'.number_format(abs($pnlValue), 2, '.', ',') : '—' }}
                        </p>
                        <p class="mt-1 font-mono text-xs text-slate-500">
                            @if ($summary['closed_count'] > 0)
                                {{ ($summary['total_pips'] > 0 ? '+' : ($summary['total_pips'] < 0 ? '−' : '')).number_format(abs($summary['total_pips']), 1, '.', ',') }} pips total
                            @else
                                Belum ada trade ditutup
                            @endif
                        </p>
                    </div>

                    <div class="workspace-panel">
                        <p class="text-xs font-semibold text-slate-500">Win Rate</p>
                        <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
                            {{ $summary['win_rate'] !== null ? number_format($summary['win_rate'], 1).'%' : '—' }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $summary['wins'] }}W · {{ $summary['losses'] }}L · {{ $summary['breakevens'] }}BE
                        </p>
                    </div>

                    <div class="workspace-panel">
                        <p class="text-xs font-semibold text-slate-500">Akumulasi R-Multiple</p>
                        @php
                            $rValue = $summary['total_r'];
                            $rSign = $rValue > 0 ? '+' : ($rValue < 0 ? '−' : '');
                        @endphp
                        <p class="mt-2 font-mono text-2xl font-bold {{ $rValue > 0 ? 'text-teal-800' : ($rValue < 0 ? 'text-rose-700' : 'text-slate-900') }}">
                            {{ $summary['avg_r'] !== null ? $rSign.number_format(abs($rValue), 2).'R' : '—' }}
                        </p>
                        <p class="mt-1 font-mono text-xs text-slate-500">
                            @if ($summary['avg_r'] !== null)
                                Rata-rata {{ ($summary['avg_r'] > 0 ? '+' : ($summary['avg_r'] < 0 ? '−' : '')).number_format(abs($summary['avg_r']), 2) }}R / trade
                            @else
                                Isi Stop Loss untuk hitung R
                            @endif
                        </p>
                    </div>

                    <div class="workspace-panel">
                        <p class="text-xs font-semibold text-slate-500">Profit Factor</p>
                        <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
                            {{ $summary['profit_factor'] !== null ? number_format($summary['profit_factor'], 2) : '—' }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Total {{ $summary['total_count'] }} catatan tersimpan
                        </p>
                    </div>
                </div>

                @if (count($summary['by_strategy']) > 0 || count($summary['by_session']) > 0 || count($summary['top_mistakes']) > 0)
                    <details class="workspace-panel-flush">
                        <summary class="flex cursor-pointer items-center justify-between gap-3 px-5 py-4 text-sm font-semibold text-slate-800">
                            <span>Breakdown Performa per Strategi, Sesi &amp; Kebiasaan</span>
                            <span class="text-xs font-medium text-teal-800">Lihat detail</span>
                        </summary>
                        <div class="grid grid-cols-1 gap-6 border-t border-slate-100 p-5 lg:grid-cols-3">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Per Strategi</h3>
                                @if (count($summary['by_strategy']) === 0)
                                    <p class="mt-2 text-xs text-slate-500">Belum ada trade selesai.</p>
                                @else
                                    <ul class="mt-3 divide-y divide-slate-100 text-xs">
                                        @foreach ($summary['by_strategy'] as $row)
                                            <li class="flex items-center justify-between gap-2 py-2">
                                                <span class="min-w-0 truncate font-semibold text-slate-800">{{ $row['label'] }} ({{ $row['count'] }})</span>
                                                <span class="shrink-0 font-mono font-bold {{ $row['net_pnl'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                                    {{ ($row['net_pnl'] > 0 ? '+' : ($row['net_pnl'] < 0 ? '−' : '')).'$'.number_format(abs($row['net_pnl']), 2) }} · {{ $row['win_rate'] }}%
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>

                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Per Sesi</h3>
                                @if (count($summary['by_session']) === 0)
                                    <p class="mt-2 text-xs text-slate-500">Belum ada trade selesai.</p>
                                @else
                                    <ul class="mt-3 divide-y divide-slate-100 text-xs">
                                        @foreach ($summary['by_session'] as $row)
                                            <li class="flex items-center justify-between gap-2 py-2">
                                                <span class="min-w-0 truncate font-semibold text-slate-800">{{ $row['label'] }} ({{ $row['count'] }})</span>
                                                <span class="shrink-0 font-mono font-bold {{ $row['net_pnl'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                                    {{ ($row['net_pnl'] > 0 ? '+' : ($row['net_pnl'] < 0 ? '−' : '')).'$'.number_format(abs($row['net_pnl']), 2) }} · {{ $row['win_rate'] }}%
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>

                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Kesalahan Paling Sering</h3>
                                @if (count($summary['top_mistakes']) === 0)
                                    <p class="mt-2 text-xs text-slate-500">Belum ada tag kesalahan tercatat.</p>
                                @else
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        @foreach ($summary['top_mistakes'] as $item)
                                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800">
                                                <span>{{ $item['tag'] }}</span>
                                                <span class="rounded bg-white px-1.5 py-0.5 font-mono text-[11px] text-rose-900">{{ $item['count'] }}x</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </details>
                @endif
            </section>

            {{-- CREATE FORM --}}
            <details class="workspace-panel-flush journal-form" {{ ($errors->any() || $prefill['opened'] || $journals->isEmpty()) ? 'open' : '' }}>
                <summary class="journal-form-summary">
                    <span class="flex items-center gap-3">
                        <span class="section-icon"><x-icon name="plus" /></span>
                        <span>
                            <span class="block text-base font-bold text-slate-900">Catat trade baru</span>
                            <span class="mt-1 block text-sm text-slate-500">Isi rencana, posisi aktif, atau langsung catat hasil posisi yang sudah tutup.</span>
                        </span>
                    </span>
                    <span class="flex items-center gap-2 text-xs font-semibold text-teal-800">Form jurnal <x-icon name="chevron-right" class="journal-form-chevron h-4 w-4" /></span>
                </summary>

                @include('trading-journals.partials.form', [
                    'action' => route('trading-journals.store'),
                    'method' => 'POST',
                    'journal' => null,
                    'prefill' => $prefill,
                    'expectedMoveSnapshots' => $expectedMoveSnapshots,
                    'options' => $options,
                    'submitLabel' => 'Simpan Trade',
                ])
            </details>

            {{-- FILTERS --}}
            <section aria-labelledby="journal-filter-heading" class="workspace-panel">
                <h2 id="journal-filter-heading" class="sr-only">Filter riwayat trading journal</h2>
                <form method="GET" action="{{ route('trading-journals.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                    <div class="lg:col-span-3">
                        <label for="filter-q" class="form-label text-xs">Cari catatan</label>
                        <div class="relative mt-1.5">
                            <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                <x-icon name="search" class="h-4 w-4" />
                            </span>
                            <input
                                id="filter-q"
                                name="q"
                                type="search"
                                value="{{ $filters['q'] }}"
                                placeholder="Simbol, strategi, tag, alasan..."
                                class="form-input w-full pl-9 text-sm"
                            >
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="filter-status" class="form-label text-xs">Status</label>
                        <select id="filter-status" name="status" class="form-input mt-1.5 w-full text-sm">
                            <option value="all" @selected($filters['status'] === 'all')>Semua status</option>
                            @foreach ($options['statuses'] as $statusKey => $statusMeta)
                                <option value="{{ $statusKey }}" @selected($filters['status'] === $statusKey)>{{ $statusMeta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="filter-outcome" class="form-label text-xs">Hasil</label>
                        <select id="filter-outcome" name="outcome" class="form-input mt-1.5 w-full text-sm">
                            <option value="all" @selected($filters['outcome'] === 'all')>Semua hasil</option>
                            @foreach ($options['outcomes'] as $outKey => $outMeta)
                                <option value="{{ $outKey }}" @selected($filters['outcome'] === $outKey)>{{ $outMeta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="filter-strategy" class="form-label text-xs">Strategi</label>
                        <select id="filter-strategy" name="strategy" class="form-input mt-1.5 w-full text-sm">
                            <option value="all" @selected($filters['strategy'] === 'all' || $filters['strategy'] === '')>Semua strategi</option>
                            @foreach ($usedStrategies as $usedStrategy)
                                <option value="{{ $usedStrategy }}" @selected($filters['strategy'] === $usedStrategy)>{{ $usedStrategy }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-1">
                        <label for="filter-side" class="form-label text-xs">Arah</label>
                        <select id="filter-side" name="side" class="form-input mt-1.5 w-full text-sm">
                            <option value="all" @selected($filters['side'] === 'all')>Semua</option>
                            <option value="buy" @selected($filters['side'] === 'buy')>BUY</option>
                            <option value="sell" @selected($filters['side'] === 'sell')>SELL</option>
                        </select>
                    </div>

                    <div class="flex flex-wrap gap-2 lg:col-span-2 lg:justify-end">
                        <button type="submit" class="ui-button ui-button--primary">Filter</button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('trading-journals.index') }}" class="ui-button ui-button--secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </section>

            {{-- HISTORY LIST --}}
            <section aria-labelledby="journal-history-heading" class="workspace-panel space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="journal-history-heading" class="text-lg font-bold text-slate-900">Riwayat Trade</h2>
                        <p class="mt-1 text-sm text-slate-500">Klik Detail untuk memperbarui status, menutup posisi, atau melengkapi evaluasi.</p>
                    </div>
                    <span class="rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700">
                        Menampilkan {{ $journals->count() }} dari {{ $journals->total() }}
                    </span>
                </div>

                @if ($journals->isEmpty())
                    <div class="empty-state">
                        <span class="empty-state-icon"><x-icon name="journal" /></span>
                        <h3>{{ $hasActiveFilters ? 'Tidak ada trade yang cocok' : 'Belum ada catatan trade' }}</h3>
                        <p>{{ $hasActiveFilters ? 'Ubah filter atau reset pencarian untuk melihat catatan lainnya.' : 'Mulai dengan mencatat rencana atau posisi aktif pertama Anda di form di atas.' }}</p>
                        @if ($hasActiveFilters)
                            <a href="{{ route('trading-journals.index') }}" class="ui-button ui-button--secondary mt-4">Reset Filter</a>
                        @endif
                    </div>
                @else
                    {{-- MOBILE CARD VIEW --}}
                    <div class="space-y-4 lg:hidden">
                        @foreach ($journals as $journal)
                            @php
                                $sideMeta = $journal->sideMeta();
                                $statusMeta = $journal->statusMeta();
                                $outcomeMeta = $journal->outcomeMeta();
                            @endphp
                            <article class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <a href="{{ route('trading-journals.show', $journal) }}" class="font-mono text-base font-bold text-slate-900 hover:text-teal-800 hover:underline">{{ $journal->symbol }}</a>
                                            <span class="rounded-md border px-2 py-0.5 text-xs font-bold {{ $sideMeta['badge_class'] }}">{{ $sideMeta['short'] }}</span>
                                            <span class="rounded-md border px-2 py-0.5 text-xs font-semibold {{ $statusMeta['badge_class'] }}">{{ $statusMeta['short'] }}</span>
                                            @if ($outcomeMeta)
                                                <span class="rounded-md border px-2 py-0.5 text-xs font-bold {{ $outcomeMeta['badge_class'] }}">{{ $outcomeMeta['label'] }}</span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ strtoupper($journal->timeframe) }}
                                            @if ($journal->sessionLabel())
                                                · {{ $journal->sessionLabel() }}
                                            @endif
                                            @if ($journal->opened_at)
                                                · {{ $journal->opened_at->timezone(config('app.timezone'))->format('d M Y H:i') }}
                                            @endif
                                        </p>
                                    </div>

                                    @if ($journal->status === 'closed')
                                        <div class="text-right">
                                            <p class="font-mono text-base font-bold {{ (float) $journal->net_pnl >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                                {{ $journal->formatSigned($journal->net_pnl, 2, '$') }}
                                            </p>
                                            <p class="font-mono text-xs text-slate-600">
                                                {{ $journal->formatSigned($journal->pips, 1, '', ' pips') }}
                                                @if ($journal->realized_r !== null)
                                                    · {{ $journal->formatSigned($journal->realized_r, 2, '', 'R') }}
                                                @endif
                                            </p>
                                        </div>
                                    @endif
                                </div>

                                <dl class="grid grid-cols-2 gap-2.5 text-xs">
                                    <div class="rounded-xl border border-slate-200 bg-white p-2.5">
                                        <dt class="text-slate-500">Entry / Lot</dt>
                                        <dd class="mt-0.5 font-mono font-bold text-slate-900">{{ $journal->formatPrice($journal->entry_price) }} · {{ $journal->rawPrice($journal->lot) }} lot</dd>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-white p-2.5">
                                        <dt class="text-slate-500">SL / TP / R:R</dt>
                                        <dd class="mt-0.5 font-mono font-bold text-slate-800">
                                            {{ $journal->formatPrice($journal->stop_loss) }} / {{ $journal->formatPrice($journal->take_profit) }}
                                            @if ($journal->planned_rr !== null)
                                                <span class="text-teal-800">(1:{{ number_format((float) $journal->planned_rr, 2) }})</span>
                                            @endif
                                        </dd>
                                    </div>
                                </dl>

                                @if ($journal->strategy || ! empty($journal->confluences) || $journal->expectedMoveSnapshot)
                                    <div class="flex flex-wrap gap-1.5 text-xs">
                                        @if ($journal->strategy)
                                            <span class="rounded-md border border-slate-200 bg-white px-2 py-1 font-semibold text-slate-800">{{ $journal->strategy }}</span>
                                        @endif
                                        @foreach ($journal->confluences ?? [] as $tag)
                                            <span class="rounded-md border border-teal-200 bg-teal-50 px-2 py-1 font-medium text-teal-800">{{ $tag }}</span>
                                        @endforeach
                                        @if ($journal->expectedMoveSnapshot)
                                            <a href="{{ route('trading-tool.expected-move.snapshots.show', $journal->expectedMoveSnapshot) }}" class="rounded-md border border-indigo-200 bg-indigo-50 px-2 py-1 font-medium text-indigo-800 hover:underline">
                                                EM: {{ $journal->expectedMoveSnapshot->title }}
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                @if ($journal->entry_reason)
                                    <p class="text-xs leading-relaxed text-slate-600">{{ $journal->entry_reason }}</p>
                                @endif

                                <div class="flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                                    @if (in_array($journal->status, ['plan', 'open'], true))
                                        <button type="button" data-trade="{{ json_encode($journal->toQuickClosePayload()) }}" @click="openCloseModal(JSON.parse($el.dataset.trade))" class="ui-button ui-button--primary">
                                            <x-icon name="check" class="h-4 w-4" />
                                            <span>Tutup Posisi</span>
                                        </button>
                                    @endif
                                    <a href="{{ route('trading-journals.show', $journal) }}" class="ui-button ui-button--secondary">Detail / Edit</a>
                                    <form method="POST" action="{{ route('trading-journals.destroy', $journal) }}" onsubmit="return confirm('Hapus catatan trade ini?')" class="ml-auto">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ui-button ui-button--secondary border-red-200 text-red-700 hover:bg-red-50">Hapus</button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{-- DESKTOP TABLE VIEW --}}
                    <div class="hidden overflow-hidden rounded-2xl border border-slate-200 lg:block">
                        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel riwayat trading journal">
                            <table class="w-full border-collapse text-left text-sm">
                                <thead class="border-b border-slate-200 bg-slate-50 text-xs text-slate-600">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 font-semibold">Waktu &amp; Setup</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Strategi &amp; Confluence</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Harga &amp; Risiko</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Hasil Otomatis</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Psikologi &amp; Evaluasi</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($journals as $journal)
                                        @php
                                            $sideMeta = $journal->sideMeta();
                                            $statusMeta = $journal->statusMeta();
                                            $outcomeMeta = $journal->outcomeMeta();
                                        @endphp
                                        <tr class="align-top hover:bg-slate-50/70">
                                            <td class="whitespace-nowrap px-4 py-4">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <a href="{{ route('trading-journals.show', $journal) }}" class="font-mono text-sm font-bold text-slate-900 hover:text-teal-800 hover:underline">{{ $journal->symbol }}</a>
                                                    <span class="rounded border px-2 py-0.5 text-[11px] font-bold {{ $sideMeta['badge_class'] }}">{{ $sideMeta['short'] }}</span>
                                                </div>
                                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                                    <span class="rounded border px-2 py-0.5 text-[11px] font-semibold {{ $statusMeta['badge_class'] }}">{{ $statusMeta['short'] }}</span>
                                                    <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700">{{ strtoupper($journal->timeframe) }}</span>
                                                    @if ($journal->sessionLabel())
                                                        <span class="text-xs text-slate-500">{{ $journal->sessionLabel() }}</span>
                                                    @endif
                                                </div>
                                                <p class="mt-1.5 text-xs text-slate-500">
                                                    {{ $journal->opened_at?->timezone(config('app.timezone'))->format('d M Y H:i') }}
                                                </p>
                                            </td>

                                            <td class="min-w-[14rem] px-4 py-4">
                                                @if ($journal->strategy)
                                                    <p class="text-xs font-bold text-slate-900">{{ $journal->strategy }}</p>
                                                @else
                                                    <p class="text-xs text-slate-400">Tanpa label strategi</p>
                                                @endif

                                                @if (! empty($journal->confluences))
                                                    <div class="mt-2 flex flex-wrap gap-1">
                                                        @foreach ($journal->confluences as $tag)
                                                            <span class="rounded border border-teal-200 bg-teal-50 px-2 py-0.5 text-[11px] font-medium text-teal-800">{{ $tag }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if ($journal->expectedMoveSnapshot)
                                                    <a href="{{ route('trading-tool.expected-move.snapshots.show', $journal->expectedMoveSnapshot) }}" class="mt-2 inline-block text-xs font-semibold text-teal-800 hover:underline">
                                                        Expected Move: {{ $journal->expectedMoveSnapshot->title }}
                                                    </a>
                                                @endif
                                            </td>

                                            <td class="whitespace-nowrap px-4 py-4 font-mono text-xs">
                                                <p class="font-bold text-slate-900">Entry: {{ $journal->formatPrice($journal->entry_price) }} <span class="font-normal text-slate-500">({{ $journal->rawPrice($journal->lot) }} lot)</span></p>
                                                <p class="mt-1 text-slate-600">SL: {{ $journal->formatPrice($journal->stop_loss) }} · TP: {{ $journal->formatPrice($journal->take_profit) }}</p>
                                                @if ($journal->exit_price !== null)
                                                    <p class="mt-1 text-slate-700">Exit: {{ $journal->formatPrice($journal->exit_price) }}</p>
                                                @endif
                                                @if ($journal->planned_rr !== null)
                                                    <p class="mt-1 font-semibold text-teal-800">Plan R:R 1:{{ number_format((float) $journal->planned_rr, 2) }}</p>
                                                @endif
                                            </td>

                                            <td class="whitespace-nowrap px-4 py-4">
                                                @if ($journal->status === 'closed')
                                                    <div class="space-y-1">
                                                        @if ($outcomeMeta)
                                                            <span class="inline-block rounded border px-2 py-0.5 text-[11px] font-bold {{ $outcomeMeta['badge_class'] }}">{{ $outcomeMeta['label'] }}</span>
                                                        @endif
                                                        <p class="font-mono text-sm font-bold {{ (float) $journal->net_pnl >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                                            {{ $journal->formatSigned($journal->net_pnl, 2, '$') }}
                                                        </p>
                                                        <p class="font-mono text-xs text-slate-600">
                                                            {{ $journal->formatSigned($journal->pips, 1, '', ' pips') }}
                                                            @if ($journal->realized_r !== null)
                                                                · {{ $journal->formatSigned($journal->realized_r, 2, '', 'R') }}
                                                            @endif
                                                        </p>
                                                    </div>
                                                @else
                                                    <span class="text-xs text-slate-500">Menunggu close</span>
                                                @endif
                                            </td>

                                            <td class="min-w-[14rem] max-w-xs px-4 py-4 text-xs">
                                                @if ($journal->emotionLabel())
                                                    <p class="font-semibold text-slate-800">Emosi: {{ $journal->emotionLabel() }}</p>
                                                @endif
                                                @if (! empty($journal->mistake_tags))
                                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                                        @foreach ($journal->mistake_tags as $tag)
                                                            <span class="rounded border border-rose-200 bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-800">{{ $tag }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @if ($journal->entry_reason)
                                                    <p class="mt-1.5 line-clamp-2 text-slate-600">{{ $journal->entry_reason }}</p>
                                                @endif
                                                @if ($journal->evaluation_notes)
                                                    <p class="mt-1 line-clamp-2 italic text-slate-500">{{ $journal->evaluation_notes }}</p>
                                                @endif
                                            </td>

                                            <td class="whitespace-nowrap px-4 py-4 text-right">
                                                <div class="flex flex-col items-end gap-2">
                                                    @if (in_array($journal->status, ['plan', 'open'], true))
                                                        <button type="button" data-trade="{{ json_encode($journal->toQuickClosePayload()) }}" @click="openCloseModal(JSON.parse($el.dataset.trade))" class="ui-button ui-button--primary min-h-11 px-3 py-2 text-xs">
                                                            <x-icon name="check" class="h-3.5 w-3.5" />
                                                            <span>Tutup Posisi</span>
                                                        </button>
                                                    @endif
                                                    <div class="flex items-center gap-2">
                                                        <a href="{{ route('trading-journals.show', $journal) }}" class="ui-button ui-button--secondary min-h-11 px-3 py-2 text-xs">Detail / Edit</a>
                                                        <form method="POST" action="{{ route('trading-journals.destroy', $journal) }}" onsubmit="return confirm('Hapus catatan trade ini?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="ui-button ui-button--secondary min-h-11 border-red-200 px-3 py-2 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="pt-2">
                        {{ $journals->links() }}
                    </div>
                @endif
            </section>
        </div>

        {{-- QUICK CLOSE MODAL --}}
        <x-modal name="quick-close-trade" focusable maxWidth="md">
            <form method="POST" :action="trade?.close_url || '#'" class="space-y-4 p-6">
                @csrf
                @method('PATCH')

                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-bold text-slate-900">Tutup Posisi <span x-text="trade?.symbol" class="font-mono"></span></h2>
                    <p class="mt-1 text-xs text-slate-500">
                        <span x-text="trade?.side_label" class="font-bold"></span> ·
                        Entry <span x-text="trade?.entry_price" class="font-mono font-semibold"></span> ·
                        Lot <span x-text="trade?.lot" class="font-mono font-semibold"></span>
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="qc-exit-price" class="form-label text-xs">Harga Exit</label>
                        <input
                            id="qc-exit-price"
                            name="exit_price"
                            type="number"
                            step="any"
                            min="0"
                            required
                            inputmode="decimal"
                            x-model="exitPrice"
                            placeholder="Harga penutupan"
                            class="form-input mt-1.5 w-full font-mono"
                        >
                    </div>
                    <div>
                        <label for="qc-commission" class="form-label text-xs">Komisi / Swap ($)</label>
                        <input
                            id="qc-commission"
                            name="commission"
                            type="number"
                            step="0.01"
                            min="0"
                            inputmode="decimal"
                            x-model="commission"
                            class="form-input mt-1.5 w-full font-mono"
                        >
                    </div>
                </div>

                <div x-cloak x-show="preview.outcome !== null" class="grid grid-cols-3 gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
                    <div>
                        <p class="text-slate-500">Pips</p>
                        <p x-text="formatMetric(preview.pips, 1)" :class="preview.pips >= 0 ? 'text-emerald-700' : 'text-rose-700'" class="mt-0.5 font-mono font-bold"></p>
                    </div>
                    <div>
                        <p class="text-slate-500">Realized R</p>
                        <p x-text="formatMetric(preview.realizedR, 2, '', 'R')" :class="preview.realizedR >= 0 ? 'text-emerald-700' : 'text-rose-700'" class="mt-0.5 font-mono font-bold"></p>
                    </div>
                    <div>
                        <p class="text-slate-500">Net P&amp;L</p>
                        <p x-text="formatMetric(preview.netPnl, 2, '$')" :class="preview.netPnl >= 0 ? 'text-emerald-700' : 'text-rose-700'" class="mt-0.5 font-mono font-bold"></p>
                    </div>
                </div>

                <div>
                    <label for="qc-emotion" class="form-label text-xs">Kondisi Emosi</label>
                    <select id="qc-emotion" name="emotion" x-model="emotion" class="form-input mt-1.5 w-full">
                        <option value="">Pilih kondisi emosi (opsional)</option>
                        @foreach ($options['emotions'] as $emotionKey => $emotionLabel)
                            <option value="{{ $emotionKey }}">{{ $emotionLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <span class="form-label text-xs">Tag Kesalahan <span class="font-normal text-slate-500">(opsional)</span></span>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($options['mistakeSuggestions'] as $mistake)
                            <button
                                type="button"
                                @click="toggleMistake(@js($mistake))"
                                :aria-pressed="mistakeTags.includes(@js($mistake))"
                                :class="mistakeTags.includes(@js($mistake)) ? 'border-rose-700 bg-rose-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                class="min-h-9 whitespace-nowrap rounded-lg border px-2.5 py-1 text-xs font-semibold"
                            >{{ $mistake }}</button>
                        @endforeach
                    </div>
                    <template x-for="tag in mistakeTags" :key="'qc-mistake-' + tag">
                        <input type="hidden" name="mistake_tags[]" :value="tag">
                    </template>
                </div>

                <div>
                    <label for="qc-notes" class="form-label text-xs">Catatan Evaluasi</label>
                    <textarea id="qc-notes" name="evaluation_notes" rows="3" maxlength="2000" x-model="evaluationNotes" placeholder="Evaluasi singkat hasil posisi..." class="form-input mt-1.5 w-full"></textarea>
                </div>

                <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" @click="$dispatch('close-modal', 'quick-close-trade')" class="ui-button ui-button--secondary">Batal</button>
                    <button type="submit" class="ui-button ui-button--primary">Simpan &amp; Tutup Posisi</button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
