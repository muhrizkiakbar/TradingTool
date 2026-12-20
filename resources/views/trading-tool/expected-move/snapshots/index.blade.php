<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold leading-tight text-gray-800">Arsip Level Expected Move</h1>
                <p class="mt-1 text-sm text-gray-500">Semua catatan level Market Maker dan perilaku harga yang sudah Anda simpan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('trading-tool.expected-move.index') }}" class="ui-button ui-button--secondary">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    <span>Kembali ke Kalkulator</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="workspace-page">
        <div class="workspace-container space-y-6">
            @if (session('success'))
                <div class="form-status" role="status">
                    {{ session('success') }}
                </div>
            @endif

            <section aria-labelledby="archive-filter-heading" class="workspace-panel">
                <h2 id="archive-filter-heading" class="sr-only">Filter arsip level tersimpan</h2>
                <form method="GET" action="{{ route('trading-tool.expected-move.snapshots.index') }}" class="grid grid-cols-1 gap-4 md:grid-cols-12 md:items-end">
                    <div class="md:col-span-5">
                        <label for="archive-search" class="form-label text-xs">Cari judul, simbol, harga, atau catatan perilaku</label>
                        <div class="relative mt-1.5">
                            <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                <x-icon name="search" class="h-4 w-4" />
                            </span>
                            <input
                                id="archive-search"
                                name="q"
                                type="search"
                                value="{{ $search }}"
                                placeholder="Contoh: XAU/USD, EUR/USD, Rejection, London..."
                                class="form-input w-full pl-9 text-sm"
                            >
                        </div>
                    </div>

                    <div class="md:col-span-3">
                        <label for="archive-bias" class="form-label text-xs">Bias pasar</label>
                        <select id="archive-bias" name="bias" class="form-input mt-1.5 w-full text-sm">
                            <option value="all" @selected($selectedBias === 'all')>Semua bias</option>
                            @foreach ($marketBiases as $biasKey => $biasMeta)
                                <option value="{{ $biasKey }}" @selected($selectedBias === $biasKey)>{{ $biasMeta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label for="archive-recorded-only" class="inline-flex min-h-11 w-full cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700">
                            <input id="archive-recorded-only" name="only_recorded" type="checkbox" value="1" @checked($onlyRecorded) class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600">
                            <span>Ada catatan level</span>
                        </label>
                    </div>

                    <div class="flex flex-wrap gap-2 md:col-span-2 md:justify-end">
                        <button type="submit" class="ui-button ui-button--primary">Terapkan</button>
                        @if ($search !== '' || $selectedBias !== 'all' || $onlyRecorded)
                            <a href="{{ route('trading-tool.expected-move.snapshots.index') }}" class="ui-button ui-button--secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </section>

            @if ($snapshots->isEmpty())
                <div class="workspace-panel">
                    <div class="empty-state">
                        <span class="empty-state-icon"><x-icon name="bookmark" /></span>
                        <h3>{{ ($search !== '' || $selectedBias !== 'all' || $onlyRecorded) ? 'Tidak ada catatan yang cocok' : 'Belum ada level yang disimpan' }}</h3>
                        <p>{{ ($search !== '' || $selectedBias !== 'all' || $onlyRecorded) ? 'Coba kata kunci lain atau hapus filter untuk melihat seluruh riwayat.' : 'Buka kalkulator Market Maker Level, masukkan Anchor dan Implied Volatility (IV), lalu simpan untuk mulai mencatat perilaku tiap level.' }}</p>
                        <div class="mt-5 flex flex-wrap justify-center gap-2">
                            @if ($search !== '' || $selectedBias !== 'all' || $onlyRecorded)
                                <a href="{{ route('trading-tool.expected-move.snapshots.index') }}" class="ui-button ui-button--secondary">Tampilkan Semua</a>
                            @endif
                            <a href="{{ route('trading-tool.expected-move.index') }}" class="ui-button ui-button--primary">Buka Kalkulator</a>
                        </div>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    @foreach ($snapshots as $snapshot)
                        @php
                            $summary = $snapshot->toSummaryArray();
                        @endphp
                        <article class="workspace-panel flex flex-col justify-between space-y-4">
                            <div class="space-y-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <a href="{{ $summary['show_url'] }}" class="text-base font-bold text-slate-900 underline-offset-4 hover:text-teal-800 hover:underline">
                                            {{ $summary['title'] }}
                                        </a>
                                        <p class="mt-1 text-xs text-slate-500">
                                            <span class="font-semibold text-slate-700">{{ $summary['symbol'] }}</span>
                                            <span> · T = {{ $summary['days'] }} hari</span>
                                            @if ($summary['session_date_display'])
                                                <span> · Ref: {{ $summary['session_date_display'] }}</span>
                                            @endif
                                            <span> · Disimpan {{ $summary['created_at_display'] }}</span>
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <span class="rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $summary['market_bias_badge_class'] }}">
                                            {{ $summary['market_bias_label'] }}
                                        </span>
                                        <span class="rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $summary['regime_badge_class'] }}">
                                            {{ $summary['regime_label'] }}
                                        </span>
                                    </div>
                                </div>

                                <dl class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                        <dt class="text-[11px] font-medium text-slate-500">Anchor (S)</dt>
                                        <dd class="mt-0.5 font-mono text-sm font-bold text-slate-900">{{ $summary['spot_formatted'] }}</dd>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                        <dt class="text-[11px] font-medium text-slate-500">IV Tahunan</dt>
                                        <dd class="mt-0.5 font-mono text-sm font-bold text-slate-900">{{ $summary['iv_formatted'] }}%</dd>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                        <dt class="text-[11px] font-medium text-slate-500">1σ Move</dt>
                                        <dd class="mt-0.5 font-mono text-sm font-bold text-teal-800">±{{ $summary['expected_move_formatted'] }}</dd>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                        <dt class="text-[11px] font-medium text-slate-500">Rentang ±1σ</dt>
                                        <dd class="mt-0.5 font-mono text-xs font-bold text-slate-800">{{ $summary['lower1_formatted'] }}–{{ $summary['upper1_formatted'] }}</dd>
                                    </div>
                                </dl>

                                @if ($summary['notes'])
                                    <p class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs leading-relaxed text-slate-600">{{ $summary['notes'] }}</p>
                                @endif

                                <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-xs font-semibold text-slate-700">Catatan Perilaku Level</span>
                                        <span class="rounded-md bg-white px-2 py-0.5 font-mono text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                                            {{ $summary['recorded_count'] }} / {{ $summary['levels_count'] }} level dicatat
                                        </span>
                                    </div>

                                    @if (count($summary['recorded_highlights']) === 0)
                                        <p class="text-xs text-slate-500">Belum ada perilaku level yang dicatat.</p>
                                    @else
                                        <ul class="space-y-1.5">
                                            @foreach ($summary['recorded_highlights'] as $item)
                                                <li class="flex flex-wrap items-baseline gap-2 text-xs">
                                                    <span class="font-mono font-bold text-slate-800">{{ $item['label'] }} ({{ $item['price_formatted'] }})</span>
                                                    <span class="rounded border px-1.5 py-0.5 text-[11px] font-semibold {{ $item['behavior_badge_class'] }}">{{ $item['behavior_label'] }}</span>
                                                    @if ($item['touched_session'])
                                                        <span class="text-slate-500">{{ $item['touched_session'] }}</span>
                                                    @endif
                                                    @if ($item['behavior_note'])
                                                        <span class="text-slate-600">{{ $item['behavior_note'] }}</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                                <a href="{{ $summary['show_url'] }}" class="ui-button ui-button--primary">
                                    <x-icon name="eye" class="h-4 w-4" />
                                    <span>Lihat &amp; Catat Perilaku</span>
                                </a>
                                <a href="{{ route('trading-tool.expected-move.index', ['snapshot' => $snapshot->id]) }}" class="ui-button ui-button--secondary">
                                    <x-icon name="refresh" class="h-4 w-4" />
                                    <span>Muat ke Kalkulator</span>
                                </a>
                                <form
                                    method="POST"
                                    action="{{ route('trading-tool.expected-move.snapshots.destroy', $snapshot) }}"
                                    onsubmit="return confirm('Hapus catatan level ini beserta semua perilaku levelnya?')"
                                    class="ml-auto"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="redirect_to" value="archive">
                                    <button type="submit" class="ui-button ui-button--secondary border-red-200 text-red-700 hover:border-red-300 hover:bg-red-50">
                                        <x-icon name="trash" class="h-4 w-4" />
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $snapshots->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
