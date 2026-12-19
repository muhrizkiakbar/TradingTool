@php
    $isEdit = $journal !== null;
    $idPrefix = $isEdit ? 'edit-tj' : 'new-tj';

    $defaultSymbol = old('symbol', $journal?->symbol ?? ($prefill['symbol'] ?? 'XAU/USD'));
    $defaultSide = old('side', $journal?->side ?? ($prefill['side'] ?? 'buy'));
    $defaultStatus = old('status', $journal?->status ?? ($prefill['status'] ?? 'open'));
    $defaultTimeframe = old('timeframe', $journal?->timeframe ?? '15m');
    $defaultSession = old('session', $journal?->session ?? '');
    $defaultStrategy = old('strategy', $journal?->strategy ?? ($prefill['strategy'] ?? ''));
    $defaultSnapshotId = (string) old('expected_move_snapshot_id', $journal?->expected_move_snapshot_id ?? ($prefill['expected_move_snapshot_id'] ?? ''));

    $defaultConfluences = old('confluences', $journal?->confluences ?? []);
    if (! is_array($defaultConfluences)) {
        $defaultConfluences = [];
    }

    $defaultMistakeTags = old('mistake_tags', $journal?->mistake_tags ?? []);
    if (! is_array($defaultMistakeTags)) {
        $defaultMistakeTags = [];
    }

    $defaultEntry = old('entry_price', $journal ? $journal->rawPrice($journal->entry_price) : ($prefill['entry_price'] ?? ''));
    $defaultSl = old('stop_loss', $journal ? $journal->rawPrice($journal->stop_loss) : '');
    $defaultTp = old('take_profit', $journal ? $journal->rawPrice($journal->take_profit) : '');
    $defaultExit = old('exit_price', $journal ? $journal->rawPrice($journal->exit_price) : '');
    $defaultLot = old('lot', $journal ? $journal->rawPrice($journal->lot) : '0.01');
    $defaultCommission = old('commission', $journal ? ($journal->rawPrice($journal->commission) ?: '0') : '0');

    $defaultOpenedAt = old('opened_at', $journal?->opened_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i'));
    $defaultClosedAt = old('closed_at', $journal?->closed_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? '');
    $defaultEmotion = old('emotion', $journal?->emotion ?? '');
    $defaultEntryReason = old('entry_reason', $journal?->entry_reason ?? '');
    $defaultEvaluationNotes = old('evaluation_notes', $journal?->evaluation_notes ?? '');

    $bootstrapPayload = [
        'symbol' => $defaultSymbol,
        'side' => $defaultSide,
        'status' => $defaultStatus,
        'timeframe' => $defaultTimeframe,
        'session' => $defaultSession,
        'strategy' => $defaultStrategy,
        'confluences' => array_values($defaultConfluences),
        'mistakeTags' => array_values($defaultMistakeTags),
        'entryPrice' => $defaultEntry,
        'stopLoss' => $defaultSl,
        'takeProfit' => $defaultTp,
        'exitPrice' => $defaultExit,
        'lot' => $defaultLot,
        'commission' => $defaultCommission,
    ];
@endphp

<div x-data="tradingJournalForm">
    <script type="application/json" id="tj-form-bootstrap">@json($bootstrapPayload)</script>

    <datalist id="{{ $idPrefix }}-symbol-presets">
        @foreach ($options['symbolPresets'] as $preset)
            <option value="{{ $preset }}"></option>
        @endforeach
    </datalist>

    <datalist id="{{ $idPrefix }}-strategy-presets">
        @foreach ($options['strategyPresets'] as $preset)
            <option value="{{ $preset }}"></option>
        @endforeach
    </datalist>

    <datalist id="{{ $idPrefix }}-session-presets">
        @foreach ($options['sessions'] as $sessionLabel)
            <option value="{{ $sessionLabel }}"></option>
        @endforeach
    </datalist>

    <form method="POST" action="{{ $action }}" class="space-y-6 p-5 sm:p-6">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            {{-- SECTION 01: IDENTITAS & SETUP --}}
            <section aria-labelledby="{{ $idPrefix }}-sec-1" class="journal-section p-5 space-y-4">
                <h3 id="{{ $idPrefix }}-sec-1" class="text-sm font-bold text-slate-900">
                    <span class="journal-section-number">01</span>Identitas &amp; Setup
                </h3>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="{{ $idPrefix }}-symbol" class="form-label text-xs">Simbol / Pair</label>
                        <input
                            id="{{ $idPrefix }}-symbol"
                            name="symbol"
                            type="text"
                            list="{{ $idPrefix }}-symbol-presets"
                            maxlength="30"
                            required
                            x-model="symbol"
                            value="{{ $defaultSymbol }}"
                            placeholder="XAU/USD"
                            class="form-input mt-1.5 w-full font-mono uppercase"
                        >
                        @error('symbol')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="{{ $idPrefix }}-timeframe" class="form-label text-xs">Timeframe</label>
                        <select id="{{ $idPrefix }}-timeframe" name="timeframe" x-model="timeframe" class="form-input mt-1.5 w-full">
                            @foreach ($options['timeframes'] as $tf)
                                <option value="{{ $tf }}" @selected($defaultTimeframe === $tf)>{{ strtoupper($tf) }}</option>
                            @endforeach
                        </select>
                        @error('timeframe')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <fieldset>
                    <legend class="form-label text-xs">Arah Posisi</legend>
                    <div class="mt-1.5 grid grid-cols-2 gap-2.5">
                        <label
                            :class="side === 'buy' ? 'border-emerald-600 bg-emerald-50 text-emerald-900' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                            class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2 text-sm font-semibold transition-colors"
                        >
                            <input type="radio" name="side" value="buy" x-model="side" @checked($defaultSide === 'buy') class="text-emerald-700 focus:ring-emerald-600">
                            <span>BUY (Long)</span>
                        </label>
                        <label
                            :class="side === 'sell' ? 'border-rose-600 bg-rose-50 text-rose-900' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                            class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2 text-sm font-semibold transition-colors"
                        >
                            <input type="radio" name="side" value="sell" x-model="side" @checked($defaultSide === 'sell') class="text-rose-700 focus:ring-rose-600">
                            <span>SELL (Short)</span>
                        </label>
                    </div>
                    @error('side')
                        <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="{{ $idPrefix }}-status" class="form-label text-xs">Status Trade</label>
                        <select id="{{ $idPrefix }}-status" name="status" x-model="status" class="form-input mt-1.5 w-full">
                            @foreach ($options['statuses'] as $statusKey => $statusMeta)
                                <option value="{{ $statusKey }}" @selected($defaultStatus === $statusKey)>{{ $statusMeta['label'] }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="{{ $idPrefix }}-session" class="form-label text-xs">Sesi Market</label>
                        <input
                            id="{{ $idPrefix }}-session"
                            name="session"
                            type="text"
                            list="{{ $idPrefix }}-session-presets"
                            maxlength="40"
                            x-model="session"
                            value="{{ $defaultSession }}"
                            placeholder="Asia / London / NY"
                            class="form-input mt-1.5 w-full"
                        >
                        @error('session')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="{{ $idPrefix }}-strategy" class="form-label text-xs">Setup / Strategi <span class="font-normal text-slate-500">(bebas ketik)</span></label>
                    <input
                        id="{{ $idPrefix }}-strategy"
                        name="strategy"
                        type="text"
                        list="{{ $idPrefix }}-strategy-presets"
                        maxlength="80"
                        x-model="strategy"
                        value="{{ $defaultStrategy }}"
                        placeholder="Contoh: Price Action, Expected Move, Scalping..."
                        class="form-input mt-1.5 w-full"
                    >
                    @error('strategy')
                        <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <span class="form-label text-xs">Confluence / Alasan Teknis <span class="font-normal text-slate-500">(opsional, multi-pilih)</span></span>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($options['confluenceSuggestions'] as $suggestion)
                            <button
                                type="button"
                                @click="toggleTag('confluences', @js($suggestion))"
                                :aria-pressed="hasTag('confluences', @js($suggestion))"
                                :class="hasTag('confluences', @js($suggestion)) ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                class="min-h-11 whitespace-nowrap rounded-xl border px-3 py-1.5 text-xs font-semibold transition-colors"
                            >{{ $suggestion }}</button>
                        @endforeach
                    </div>

                    <div class="mt-2.5 flex gap-2">
                        <label for="{{ $idPrefix }}-custom-confluence" class="sr-only">Tambah tag konfluensi lain</label>
                        <input
                            id="{{ $idPrefix }}-custom-confluence"
                            type="text"
                            maxlength="50"
                            x-model="customConfluence"
                            @keydown.enter.prevent="addCustomTag('confluences', 'customConfluence')"
                            placeholder="Tambah tag konfluensi sendiri..."
                            class="form-input flex-1 text-sm"
                        >
                        <button type="button" @click="addCustomTag('confluences', 'customConfluence')" class="ui-button ui-button--secondary shrink-0">Tambah</button>
                    </div>

                    <div x-cloak x-show="confluences.length > 0" class="mt-2.5 flex flex-wrap gap-2">
                        <template x-for="tag in confluences" :key="tag">
                            <span class="inline-flex min-h-9 items-center gap-1.5 whitespace-nowrap rounded-lg border border-teal-200 bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-800">
                                <span x-text="tag"></span>
                                <button type="button" @click="toggleTag('confluences', tag)" :aria-label="'Hapus konfluensi ' + tag" class="shrink-0 rounded text-teal-700 hover:text-teal-950">&times;</button>
                            </span>
                        </template>
                    </div>

                    <template x-for="tag in confluences" :key="'hidden-conf-' + tag">
                        <input type="hidden" name="confluences[]" :value="tag">
                    </template>
                </div>

                <div>
                    <label for="{{ $idPrefix }}-em-snapshot" class="form-label text-xs">Referensi Expected Move <span class="font-normal text-slate-500">(opsional)</span></label>
                    <select id="{{ $idPrefix }}-em-snapshot" name="expected_move_snapshot_id" class="form-input mt-1.5 w-full">
                        <option value="">Tidak ditautkan</option>
                        @foreach ($expectedMoveSnapshots as $snap)
                            <option value="{{ $snap->id }}" @selected($defaultSnapshotId === (string) $snap->id)>
                                {{ $snap->title }} (Anchor ${{ number_format((float) $snap->spot_price, 2, '.', ',') }})
                            </option>
                        @endforeach
                    </select>
                    @error('expected_move_snapshot_id')
                        <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            {{-- SECTION 02: HARGA, RISIKO & KALKULASI OTOMATIS --}}
            <section aria-labelledby="{{ $idPrefix }}-sec-2" class="journal-section p-5 space-y-4">
                <h3 id="{{ $idPrefix }}-sec-2" class="text-sm font-bold text-slate-900">
                    <span class="journal-section-number">02</span>Harga, Risiko &amp; Hasil Otomatis
                </h3>

                <div>
                    <label for="{{ $idPrefix }}-entry" class="form-label text-xs">Harga Entry</label>
                    <input
                        id="{{ $idPrefix }}-entry"
                        name="entry_price"
                        type="number"
                        step="any"
                        min="0"
                        required
                        inputmode="decimal"
                        x-model="entryPrice"
                        value="{{ $defaultEntry }}"
                        placeholder="Contoh: 3785.50"
                        class="form-input mt-1.5 w-full font-mono"
                    >
                    @error('entry_price')
                        <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="{{ $idPrefix }}-sl" class="form-label text-xs">Stop Loss <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input
                            id="{{ $idPrefix }}-sl"
                            name="stop_loss"
                            type="number"
                            step="any"
                            min="0"
                            inputmode="decimal"
                            x-model="stopLoss"
                            value="{{ $defaultSl }}"
                            placeholder="Harga SL"
                            class="form-input mt-1.5 w-full font-mono"
                        >
                        @error('stop_loss')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="{{ $idPrefix }}-tp" class="form-label text-xs">Take Profit <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input
                            id="{{ $idPrefix }}-tp"
                            name="take_profit"
                            type="number"
                            step="any"
                            min="0"
                            inputmode="decimal"
                            x-model="takeProfit"
                            value="{{ $defaultTp }}"
                            placeholder="Harga TP"
                            class="form-input mt-1.5 w-full font-mono"
                        >
                        @error('take_profit')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <p x-cloak x-show="preview.slWarning" x-text="preview.slWarning" class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900"></p>
                <p x-cloak x-show="preview.tpWarning" x-text="preview.tpWarning" class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900"></p>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="{{ $idPrefix }}-lot" class="form-label text-xs">Lot</label>
                        <input
                            id="{{ $idPrefix }}-lot"
                            name="lot"
                            type="number"
                            step="0.01"
                            min="0.01"
                            max="100"
                            required
                            inputmode="decimal"
                            x-model="lot"
                            value="{{ $defaultLot }}"
                            class="form-input mt-1.5 w-full font-mono"
                        >
                        @error('lot')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="{{ $idPrefix }}-commission" class="form-label text-xs">Komisi / Swap ($)</label>
                        <input
                            id="{{ $idPrefix }}-commission"
                            name="commission"
                            type="number"
                            step="0.01"
                            min="0"
                            inputmode="decimal"
                            x-model="commission"
                            value="{{ $defaultCommission }}"
                            class="form-input mt-1.5 w-full font-mono"
                        >
                        @error('commission')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div x-cloak x-show="status === 'closed'" class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                    <div>
                        <label for="{{ $idPrefix }}-exit" class="form-label text-xs">Harga Exit (Close)</label>
                        <input
                            id="{{ $idPrefix }}-exit"
                            name="exit_price"
                            type="number"
                            step="any"
                            min="0"
                            :required="status === 'closed'"
                            inputmode="decimal"
                            x-model="exitPrice"
                            value="{{ $defaultExit }}"
                            placeholder="Harga penutupan posisi"
                            class="form-input mt-1.5 w-full font-mono"
                        >
                        @error('exit_price')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="{{ $idPrefix }}-closed-at" class="form-label text-xs">Waktu Tutup <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input
                            id="{{ $idPrefix }}-closed-at"
                            name="closed_at"
                            type="datetime-local"
                            value="{{ $defaultClosedAt }}"
                            class="form-input mt-1.5 w-full"
                        >
                    </div>
                </div>

                <div>
                    <label for="{{ $idPrefix }}-opened-at" class="form-label text-xs">Waktu Entry</label>
                    <input
                        id="{{ $idPrefix }}-opened-at"
                        name="opened_at"
                        type="datetime-local"
                        value="{{ $defaultOpenedAt }}"
                        class="form-input mt-1.5 w-full"
                    >
                </div>

                {{-- LIVE AUTO METRIC PREVIEW --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-800">Kalkulasi Otomatis</span>
                        <span x-text="preview.specLabel" class="text-[11px] font-medium text-slate-500"></span>
                    </div>

                    <dl class="grid grid-cols-2 gap-2.5 text-xs">
                        <div class="rounded-lg border border-slate-200 bg-white p-2.5">
                            <dt class="text-slate-500">Planned R:R</dt>
                            <dd x-text="preview.plannedRr !== null ? '1 : ' + preview.plannedRr.toFixed(2) : '—'" class="mt-0.5 font-mono font-bold text-slate-900"></dd>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-white p-2.5">
                            <dt class="text-slate-500">Risiko ke SL</dt>
                            <dd x-text="preview.riskUsd !== null ? '−$' + preview.riskUsd.toFixed(2) + ' (' + preview.riskPips + ' pips)' : '—'" class="mt-0.5 font-mono font-bold text-rose-700"></dd>
                        </div>
                    </dl>

                    <div x-cloak x-show="status === 'closed' && preview.outcome !== null" class="grid grid-cols-3 gap-2 border-t border-slate-200 pt-3 text-xs">
                        <div class="rounded-lg border border-slate-200 bg-white p-2.5">
                            <p class="text-slate-500">Pips</p>
                            <p x-text="formatMetric(preview.pips, 1, '', '')" :class="preview.pips > 0 ? 'text-emerald-700' : (preview.pips < 0 ? 'text-rose-700' : 'text-slate-800')" class="mt-0.5 font-mono font-bold"></p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-white p-2.5">
                            <p class="text-slate-500">Realized R</p>
                            <p x-text="formatMetric(preview.realizedR, 2, '', 'R')" :class="preview.realizedR > 0 ? 'text-emerald-700' : (preview.realizedR < 0 ? 'text-rose-700' : 'text-slate-800')" class="mt-0.5 font-mono font-bold"></p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-white p-2.5">
                            <p class="text-slate-500">Net P&amp;L</p>
                            <p x-text="formatMetric(preview.netPnl, 2, '$', '')" :class="preview.netPnl > 0 ? 'text-emerald-700' : (preview.netPnl < 0 ? 'text-rose-700' : 'text-slate-800')" class="mt-0.5 font-mono font-bold"></p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- SECTION 03: PSIKOLOGI & EVALUASI --}}
            <section aria-labelledby="{{ $idPrefix }}-sec-3" class="journal-section p-5 space-y-4">
                <h3 id="{{ $idPrefix }}-sec-3" class="text-sm font-bold text-slate-900">
                    <span class="journal-section-number">03</span>Psikologi &amp; Evaluasi
                </h3>

                <div>
                    <label for="{{ $idPrefix }}-emotion" class="form-label text-xs">Kondisi Emosi</label>
                    <select id="{{ $idPrefix }}-emotion" name="emotion" class="form-input mt-1.5 w-full">
                        <option value="">Pilih kondisi emosi (opsional)</option>
                        @foreach ($options['emotions'] as $emotionKey => $emotionLabel)
                            <option value="{{ $emotionKey }}" @selected($defaultEmotion === $emotionKey)>{{ $emotionLabel }}</option>
                        @endforeach
                    </select>
                    @error('emotion')
                        <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <span class="form-label text-xs">Tag Kesalahan <span class="font-normal text-slate-500">(opsional)</span></span>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($options['mistakeSuggestions'] as $mistake)
                            <button
                                type="button"
                                @click="toggleTag('mistakeTags', @js($mistake))"
                                :aria-pressed="hasTag('mistakeTags', @js($mistake))"
                                :class="hasTag('mistakeTags', @js($mistake)) ? 'border-rose-700 bg-rose-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                class="min-h-11 whitespace-nowrap rounded-xl border px-3 py-1.5 text-xs font-semibold transition-colors"
                            >{{ $mistake }}</button>
                        @endforeach
                    </div>

                    <div class="mt-2.5 flex gap-2">
                        <label for="{{ $idPrefix }}-custom-mistake" class="sr-only">Tambah tag kesalahan lain</label>
                        <input
                            id="{{ $idPrefix }}-custom-mistake"
                            type="text"
                            maxlength="50"
                            x-model="customMistake"
                            @keydown.enter.prevent="addCustomTag('mistakeTags', 'customMistake')"
                            placeholder="Tambah tag kesalahan sendiri..."
                            class="form-input flex-1 text-sm"
                        >
                        <button type="button" @click="addCustomTag('mistakeTags', 'customMistake')" class="ui-button ui-button--secondary shrink-0">Tambah</button>
                    </div>

                    <div x-cloak x-show="mistakeTags.length > 0" class="mt-2.5 flex flex-wrap gap-2">
                        <template x-for="tag in mistakeTags" :key="tag">
                            <span class="inline-flex min-h-9 items-center gap-1.5 whitespace-nowrap rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800">
                                <span x-text="tag"></span>
                                <button type="button" @click="toggleTag('mistakeTags', tag)" :aria-label="'Hapus tag kesalahan ' + tag" class="shrink-0 rounded text-rose-700 hover:text-rose-950">&times;</button>
                            </span>
                        </template>
                    </div>

                    <template x-for="tag in mistakeTags" :key="'hidden-mistake-' + tag">
                        <input type="hidden" name="mistake_tags[]" :value="tag">
                    </template>
                </div>

                <div>
                    <label for="{{ $idPrefix }}-reason" class="form-label text-xs">Alasan Entry &amp; Konteks Market</label>
                    <textarea
                        id="{{ $idPrefix }}-reason"
                        name="entry_reason"
                        rows="3"
                        maxlength="2000"
                        placeholder="Kenapa setup ini layak diambil? Apa konfirmasi harga atau level kuncinya?"
                        class="form-input mt-1.5 w-full"
                    >{{ $defaultEntryReason }}</textarea>
                    @error('entry_reason')
                        <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="{{ $idPrefix }}-evaluation" class="form-label text-xs">Catatan Evaluasi</label>
                    <textarea
                        id="{{ $idPrefix }}-evaluation"
                        name="evaluation_notes"
                        rows="3"
                        maxlength="2000"
                        placeholder="Apa yang berjalan baik atau perlu diperbaiki setelah posisi ditutup?"
                        class="form-input mt-1.5 w-full"
                    >{{ $defaultEvaluationNotes }}</textarea>
                    @error('evaluation_notes')
                        <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </section>
        </div>

        <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs leading-relaxed text-slate-500">Pips, R-Multiple, dan Net P&amp;L dihitung otomatis ketika status trade diset ke Selesai (Closed).</p>
            <button type="submit" class="ui-button ui-button--primary shrink-0">
                <x-icon name="journal" class="h-4 w-4" />
                <span>{{ $submitLabel }}</span>
            </button>
        </div>
    </form>
</div>
