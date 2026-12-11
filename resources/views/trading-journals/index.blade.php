<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold leading-tight text-gray-800">
                Trading Journal
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Catat kondisi pasar, alasan entry, dan batas risiko untuk evaluasi berikutnya.
            </p>
        </div>
    </x-slot>

    <div class="workspace-page journal-page">
        <div class="workspace-container">

            @if (session('success'))
                <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div x-data x-init="$el.focus()" tabindex="-1" role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-bold">Periksa kembali input Anda:</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-6">

                {{-- FORM --}}
                <div>
                    <details class="workspace-panel-flush journal-form" open>
                        <summary class="journal-form-summary">
                            <span class="flex items-center gap-3"><span class="section-icon"><x-icon name="plus" /></span><span><span class="block text-base font-bold text-slate-900">Catat setup baru</span><span class="mt-1 block text-sm text-slate-500">Isi kondisi pasar, harga entry, dan batas risiko Anda.</span></span></span>
                            <span class="flex items-center gap-2 text-xs font-semibold text-teal-800">Form jurnal <x-icon name="chevron-right" class="journal-form-chevron h-4 w-4" /></span>
                        </summary>

                        <form method="POST" action="{{ route('trading-journals.store') }}" class="space-y-5 p-5 sm:p-6">
                            @csrf
                            <div class="journal-form-grid space-y-4 xl:space-y-0">
                            <details class="journal-section" open>
                                <summary><span><span class="journal-section-number">01</span>Kondisi pasar</span></summary>
                                <div class="journal-section-body">

                            {{-- MA 200 --}}
                            <div>
                                <label class="block text-sm font-semibold text-gray-700">
                                    Harga pada MA 200
                                </label>

                                <div class="mt-2 grid grid-cols-2 gap-3">
                                    <input
                                        type="text"
                                        aria-label="Harga pada MA 200"
                                        name="ma200_price"
                                        value="{{ old('ma200_price') }}"
                                        inputmode="decimal"
                                        placeholder="Contoh: 12500"
                                        class="rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >

                                    <select
                                        id="ma200-position"
                                        name="ma200_position" aria-label="Posisi harga terhadap MA 200"
                                        class="rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="">Posisi</option>
                                        <option value="atas" @selected(old('ma200_position') === 'atas')>Atas</option>
                                        <option value="bawah" @selected(old('ma200_position') === 'bawah')>Bawah</option>
                                    </select>
                                </div>

                                @error('ma200_price')
                                    <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                                @enderror

                                @error('ma200_position')
                                    <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- MA 20 --}}
                            <div>
                                <label class="block text-sm font-semibold text-gray-700">
                                    Harga pada MA 20
                                </label>

                                <div class="mt-2 grid grid-cols-2 gap-3">
                                    <input
                                        type="text"
                                        name="ma20_price" aria-label="Harga pada MA 20"
                                        value="{{ old('ma20_price') }}"
                                        inputmode="decimal"
                                        placeholder="Contoh: 12500"
                                        class="rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >

                                    <select
                                        id="ma20-position"
                                        name="ma20_position" aria-label="Posisi harga terhadap MA 20"
                                        class="rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="">Posisi</option>
                                        <option value="atas" @selected(old('ma20_position') === 'atas')>Atas</option>
                                        <option value="bawah" @selected(old('ma20_position') === 'bawah')>Bawah</option>
                                    </select>
                                </div>

                                @error('ma20_price')
                                    <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                                @enderror

                                @error('ma20_position')
                                    <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Trend --}}
                            <div>
                                <label class="block text-sm font-semibold text-gray-700">
                                    Tren
                                </label>

                                <select
                                    id="trend-input"
                                    name="trend" aria-label="Tren"
                                    class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Pilih Tren</option>
                                    <option value="bullish" @selected(old('trend') === 'bullish')>Bullish</option>
                                    <option value="bearish" @selected(old('trend') === 'bearish')>Bearish</option>
                                </select>

                                @error('trend')
                                    <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Preview Fase MA --}}
                            <div id="ma-phase-preview" class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                                <p class="font-bold text-slate-800">
                                    Fase Moving Average
                                </p>

                                <p id="ma-phase-title" class="mt-1 font-bold">
                                    Lengkapi Trend, MA200, dan MA20
                                </p>

                                <p id="ma-phase-action" class="mt-1">
                                    Sistem akan membaca fase market secara otomatis.
                                </p>

                                <div class="mt-3 grid grid-cols-1 gap-2 text-xs sm:grid-cols-2">
                                    <div>
                                        <span class="font-semibold">Alokasi Lot:</span>
                                        <span id="ma-phase-lot">-</span>
                                    </div>

                                    <div>
                                        <span class="font-semibold">Sinyal:</span>
                                        <span id="ma-phase-signal">-</span>
                                    </div>
                                </div>
                            </div>

                                </div>
                            </details>
                            <details class="journal-section" open>
                                <summary><span><span class="journal-section-number">02</span>Konfirmasi indikator</span></summary>
                                <div class="journal-section-body">

                            {{-- RSI --}}
                            <div>
                                <label for="rsi-value" class="block text-sm font-semibold text-gray-700">
                                    Nilai RSI
                                </label>

                                <input
                                    id="rsi-value"
                                    type="text"
                                    name="rsi_value"
                                    value="{{ old('rsi_value') }}"
                                    inputmode="numeric"
                                    placeholder="0 - 100"
                                    class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                <p class="mt-1 text-xs text-gray-500">
                                    Masukkan nilai RSI 0 sampai 100. Tidak boleh entry jika berada di range 42 - 62.
                                </p>

                                <p id="rsi-warning" class="mt-2 hidden rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-medium text-red-700">
                                    Tidak boleh entry ketika RSI berada di range 42 sampai 62.
                                </p>

                                @error('rsi_value')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror

                                <div class="mt-3">
                                    <label class="block text-sm font-semibold text-gray-700">
                                        RSI Patah
                                    </label>

                                    <select
                                        name="rsi_break" aria-label="RSI patah"
                                        class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="">Pilih</option>
                                        <option value="1" @selected(old('rsi_break') === '1')>Ya</option>
                                        <option value="0" @selected(old('rsi_break') === '0')>Tidak</option>
                                    </select>

                                    @error('rsi_break')
                                        <p class="mt-2 text-sm font-medium text-red-600">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>
                            </div>

                            {{-- Stochastic --}}
                            <div>
                                <label for="stochastic-value" class="block text-sm font-semibold text-gray-700">
                                    Nilai Stochastic
                                </label>

                                <input
                                    id="stochastic-value"
                                    type="text"
                                    name="stochastic_value"
                                    value="{{ old('stochastic_value') }}"
                                    inputmode="numeric"
                                    placeholder="0 - 100"
                                    class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                <p class="mt-1 text-xs text-gray-500">
                                    Masukkan nilai Stochastic 0 sampai 100. Tidak boleh entry jika berada di range 42 - 62.
                                </p>

                                <p id="stochastic-warning" class="mt-2 hidden rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-medium text-red-700">
                                    Tidak boleh entry ketika Stochastic berada di range 42 sampai 62.
                                </p>

                                @error('stochastic_value')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror

                                <div class="mt-3">
                                    <label class="block text-sm font-semibold text-gray-700">
                                        Stochastic Patah
                                    </label>

                                    <select
                                        name="stochastic_break" aria-label="Stochastic patah"
                                        class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="">Pilih</option>
                                        <option value="1" @selected(old('stochastic_break') === '1')>Ya</option>
                                        <option value="0" @selected(old('stochastic_break') === '0')>Tidak</option>
                                    </select>

                                    @error('stochastic_break')
                                        <p class="mt-2 text-sm font-medium text-red-600">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>
                            </div>

                                </div>
                            </details>
                            <details class="journal-section" open>
                                <summary><span><span class="journal-section-number">03</span>Entry & manajemen risiko</span></summary>
                                <div class="journal-section-body">

                            {{-- Timeframe --}}
                            <div>
                                <label class="block text-sm font-semibold text-gray-700">
                                    Entry Timeframe
                                </label>

                                <select
                                    name="entry_timeframe" aria-label="Timeframe entry"
                                    class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Pilih Timeframe</option>
                                    <option value="1m" @selected(old('entry_timeframe') === '1m')>1m</option>
                                    <option value="5m" @selected(old('entry_timeframe') === '5m')>5m</option>
                                    <option value="15m" @selected(old('entry_timeframe') === '15m')>15m</option>
                                    <option value="1h" @selected(old('entry_timeframe') === '1h')>1H</option>
                                </select>

                                @error('entry_timeframe')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Entry Price --}}
                            <div>
                                <label class="block text-sm font-semibold text-gray-700">
                                    Harga Entry
                                </label>

                                <input
                                    type="text"
                                    name="entry_price" aria-label="Harga entry"
                                    value="{{ old('entry_price') }}"
                                    inputmode="decimal"
                                    placeholder="Contoh: 12500.75"
                                    class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                <p class="mt-1 text-xs text-gray-500">
                                    Harga saat open posisi. Tanpa koma dan maksimal 2 angka desimal.
                                </p>

                                @error('entry_price')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Deviation --}}
                            <div>
                                <label class="block text-sm font-semibold text-gray-700">
                                    Deviasi Saat Stochastic Bergabung
                                </label>

                                <input
                                    type="text"
                                    name="stoch_join_deviation" aria-label="Deviasi saat Stochastic bergabung"
                                    value="{{ old('stoch_join_deviation') }}"
                                    inputmode="decimal"
                                    placeholder="0 - 100"
                                    class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                @error('stoch_join_deviation')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Lot --}}
                            <div>
                                <label class="block text-sm font-semibold text-gray-700">
                                    Lot
                                </label>

                                <input
                                    type="text"
                                    name="lot" aria-label="Lot"
                                    value="{{ old('lot') }}"
                                    inputmode="decimal"
                                    placeholder="0.01 - 5"
                                    class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                @error('lot')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- TP --}}
                            <div>
                                <label class="block text-sm font-semibold text-gray-700">
                                    Target Profit
                                </label>

                                <div class="mt-2 grid grid-cols-2 gap-3">
                                    @for ($i = 1; $i <= 6; $i++)
                                        <input
                                            type="text"
                                            name="tp{{ $i }}" aria-label="Target profit {{ $i }}"
                                            value="{{ old('tp'.$i) }}"
                                            inputmode="decimal"
                                            placeholder="TP{{ $i }}"
                                            class="rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                    @endfor
                                </div>

                                @for ($i = 1; $i <= 6; $i++)
                                    @error('tp'.$i)
                                        <p class="mt-2 text-sm font-medium text-red-600">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                @endfor
                            </div>

                            {{-- Take Profit & Stop Loss --}}
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700">
                                        Take Profit
                                    </label>

                                    <input
                                        type="text"
                                        name="take_profit" aria-label="Take profit"
                                        value="{{ old('take_profit') }}"
                                        inputmode="decimal"
                                        placeholder="Harga"
                                        class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >

                                    @error('take_profit')
                                        <p class="mt-2 text-sm font-medium text-red-600">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700">
                                        Stoploss
                                    </label>

                                    <input
                                        type="text"
                                        name="stop_loss" aria-label="Stop loss"
                                        value="{{ old('stop_loss') }}"
                                        inputmode="decimal"
                                        placeholder="Harga"
                                        class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >

                                    @error('stop_loss')
                                        <p class="mt-2 text-sm font-medium text-red-600">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>
                            </div>

                                </div>
                            </details>
                            </div>
                            <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-xs leading-relaxed text-slate-500">Periksa harga entry, target, dan stoploss sebelum menyimpan.</p>
                                <button type="submit" class="ui-button ui-button--primary shrink-0"><x-icon name="journal" class="h-4 w-4" />Simpan jurnal</button>
                            </div>
                        </form>
                    </details>
                </div>

                {{-- LIST --}}
                <div class="journal-history">
                    <div class="workspace-panel">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="text-lg font-bold text-gray-900">
                                    Riwayat jurnal
                                </h2>
                                <p class="mt-1 text-sm text-gray-500">
                                    Setup yang sudah Anda catat, beserta rencana target dan risikonya.
                                </p>
                            </div>

                            <div class="rounded-2xl bg-slate-50 px-4 py-3 text-sm ring-1 ring-slate-100">
                                <span class="text-gray-500">Total:</span>
                                <span class="font-bold text-gray-900">{{ $journals->total() }}</span>
                            </div>
                        </div>

                        {{-- MOBILE CARD VIEW --}}
                        <div class="mt-6 space-y-4 lg:hidden">
                            @forelse ($journals as $journal)
                                @php
                                    $maPhase = $journal->moving_average_phase ?? [
                                        'phase' => '-',
                                        'badge_class' => 'bg-slate-100 text-slate-700',
                                        'border_class' => 'border-slate-200 bg-slate-50',
                                        'signal' => '-',
                                        'lot_allocation' => '-',
                                        'action_plan' => '-',
                                        'target_plan' => '-',
                                        'stoploss_plan' => '-',
                                    ];

                                    $formatNumber = function ($value) {
                                        if ($value === null || $value === '') {
                                            return '-';
                                        }

                                        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
                                    };
                                @endphp

                                <div class="rounded-3xl border border-gray-100 bg-white p-4 shadow-sm">
                                    {{-- Header --}}
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-xs font-medium text-gray-500">
                                                {{ $journal->created_at->format('d/m/Y H:i') }}
                                            </p>

                                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $journal->trend === 'bullish' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                                    {{ strtoupper($journal->trend) }}
                                                </span>

                                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $maPhase['badge_class'] }}">
                                                    {{ $maPhase['phase'] }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="rounded-2xl bg-slate-50 px-3 py-2 text-right ring-1 ring-slate-100">
                                            <p class="text-xs text-gray-500">TF</p>
                                            <p class="font-black text-gray-900">
                                                {{ strtoupper($journal->entry_timeframe) }}
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Entry & Lot --}}
                                    <div class="mt-4 grid grid-cols-2 gap-3">
                                        <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                            <p class="text-xs text-gray-500">Harga Entry</p>
                                            <p class="mt-1 text-lg font-black text-gray-900">
                                                {{ $formatNumber($journal->entry_price) }}
                                            </p>
                                        </div>

                                        <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                            <p class="text-xs text-gray-500">Lot</p>
                                            <p class="mt-1 text-lg font-black text-gray-900">
                                                {{ $formatNumber($journal->lot) }}
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Indicator --}}
                                    <div class="mt-3 grid grid-cols-2 gap-3">
                                        <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                            <p class="text-xs text-gray-500">RSI</p>
                                            <p class="mt-1 font-bold text-gray-900">
                                                {{ $journal->rsi_value }}
                                            </p>
                                            <p class="mt-1 text-xs text-gray-500">
                                                Patah: {{ $journal->rsi_break ? 'Ya' : 'Tidak' }}
                                            </p>
                                        </div>

                                        <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                            <p class="text-xs text-gray-500">Stochastic</p>
                                            <p class="mt-1 font-bold text-gray-900">
                                                {{ $journal->stochastic_value }}
                                            </p>
                                            <p class="mt-1 text-xs text-gray-500">
                                                Patah: {{ $journal->stochastic_break ? 'Ya' : 'Tidak' }}
                                            </p>
                                        </div>
                                    </div>

                                    {{-- MA Phase Plan --}}
                                    <div class="mt-4 rounded-2xl border {{ $maPhase['border_class'] }} p-4">
                                        <div class="flex items-center justify-between gap-3">
                                            <div>
                                                <p class="text-xs font-medium opacity-80">
                                                    Rencana Trading
                                                </p>
                                                <p class="mt-1 font-black">
                                                    {{ $maPhase['signal'] }}
                                                </p>
                                            </div>

                                            <div class="rounded-xl bg-white/70 px-3 py-2 text-right text-xs font-bold">
                                                Lot {{ $maPhase['lot_allocation'] }}
                                            </div>
                                        </div>

                                        <p class="mt-3 text-sm">
                                            {{ $maPhase['action_plan'] }}
                                        </p>

                                        <details class="mt-3">
                                            <summary class="cursor-pointer text-sm font-bold">
                                                Lihat detail target & stoploss
                                            </summary>

                                            <div class="mt-3 space-y-2 text-sm">
                                                <div class="rounded-xl bg-white/70 p-3">
                                                    <p class="font-bold">Target Plan</p>
                                                    <p class="mt-1">{{ $maPhase['target_plan'] }}</p>
                                                </div>

                                                <div class="rounded-xl bg-white/70 p-3">
                                                    <p class="font-bold">Stoploss Plan</p>
                                                    <p class="mt-1">{{ $maPhase['stoploss_plan'] }}</p>
                                                </div>
                                            </div>
                                        </details>
                                    </div>

                                    {{-- TP / SL --}}
                                    <details class="mt-4 rounded-2xl border border-gray-100 bg-slate-50 p-4">
                                        <summary class="cursor-pointer font-bold text-gray-800">
                                            Target Profit & Stoploss
                                        </summary>

                                        <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                                            <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">TP1: <b>{{ $formatNumber($journal->tp1) }}</b></div>
                                            <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">TP2: <b>{{ $formatNumber($journal->tp2) }}</b></div>
                                            <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">TP3: <b>{{ $formatNumber($journal->tp3) }}</b></div>
                                            <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">TP4: <b>{{ $formatNumber($journal->tp4) }}</b></div>
                                            <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">TP5: <b>{{ $formatNumber($journal->tp5) }}</b></div>
                                            <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">TP6: <b>{{ $formatNumber($journal->tp6) }}</b></div>

                                            <div class="rounded-xl bg-emerald-50 p-3 text-emerald-700 ring-1 ring-emerald-100">
                                                Take: <b>{{ $formatNumber($journal->take_profit) }}</b>
                                            </div>

                                            <div class="rounded-xl bg-red-50 p-3 text-red-700 ring-1 ring-red-100">
                                                SL: <b>{{ $formatNumber($journal->stop_loss) }}</b>
                                            </div>
                                        </div>
                                    </details>

                                    {{-- MA Detail --}}
                                    <details class="mt-3 rounded-2xl border border-gray-100 bg-slate-50 p-4">
                                        <summary class="cursor-pointer font-bold text-gray-800">
                                            Detail MA
                                        </summary>

                                        <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                                            <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                                <p class="text-xs text-gray-500">MA200</p>
                                                <p class="font-bold text-gray-900">
                                                    {{ $formatNumber($journal->ma200_price) }}
                                                </p>
                                                <p class="text-xs text-gray-500">
                                                    Posisi: {{ strtoupper($journal->ma200_position) }}
                                                </p>
                                            </div>

                                            <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                                <p class="text-xs text-gray-500">MA20</p>
                                                <p class="font-bold text-gray-900">
                                                    {{ $formatNumber($journal->ma20_price) }}
                                                </p>
                                                <p class="text-xs text-gray-500">
                                                    Posisi: {{ strtoupper($journal->ma20_position) }}
                                                </p>
                                            </div>
                                        </div>
                                    </details>

                                    {{-- Footer Action --}}
                                    <div class="mt-4 flex items-center justify-between gap-3">
                                        <div class="text-sm">
                                            <span class="text-gray-500">Deviasi:</span>
                                            <span class="font-bold text-gray-900">
                                                {{ $formatNumber($journal->stoch_join_deviation) }}
                                            </span>
                                        </div>

                                        <form
                                            method="POST"
                                            action="{{ route('trading-journals.destroy', $journal) }}"
                                            onsubmit="return confirm('Hapus catatan jurnal ini? Tindakan ini tidak bisa dibatalkan.')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="rounded-xl bg-red-50 px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-100"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-3xl border-2 border-dashed border-gray-200 bg-slate-50 p-8 text-center">
                                        <span class="empty-state-icon"><x-icon name="journal" class="h-6 w-6" /></span>

                                    <h4 class="mt-4 text-lg font-bold text-gray-900">
                                        Belum ada jurnal trading
                                    </h4>

                                    <p class="mt-2 text-sm text-gray-500">
                                        Catat setup pertama Anda lewat form di atas.
                                    </p>
                                </div>
                            @endforelse
                        </div>

                        {{-- DESKTOP TABLE VIEW --}}
                        <div class="mt-6 hidden overflow-hidden rounded-3xl border border-gray-100 lg:block">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead>
                                        <tr class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-gray-500">
                                            <th class="px-5 py-4">Setup</th>
                                            <th class="px-5 py-4">Fase MA</th>
                                            <th class="px-5 py-4">Indikator</th>
                                            <th class="px-5 py-4">Risk / Target</th>
                                            <th class="px-5 py-4">Rencana</th>
                                            <th class="px-5 py-4 text-right">Aksi</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        @forelse ($journals as $journal)
                                            @php
                                                $maPhase = $journal->moving_average_phase ?? [
                                                    'phase' => '-',
                                                    'badge_class' => 'bg-slate-100 text-slate-700',
                                                    'border_class' => 'border-slate-200 bg-slate-50',
                                                    'signal' => '-',
                                                    'lot_allocation' => '-',
                                                    'action_plan' => '-',
                                                    'target_plan' => '-',
                                                    'stoploss_plan' => '-',
                                                ];

                                                $formatNumber = function ($value) {
                                                    if ($value === null || $value === '') {
                                                        return '-';
                                                    }

                                                    return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
                                                };
                                            @endphp

                                            <tr class="align-top hover:bg-slate-50/70">
                                                {{-- Setup --}}
                                                <td class="px-5 py-5">
                                                    <div class="space-y-2">
                                                        <div class="text-xs text-gray-500">
                                                            {{ $journal->created_at->format('d/m/Y H:i') }}
                                                        </div>

                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $journal->trend === 'bullish' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                                                {{ strtoupper($journal->trend) }}
                                                            </span>

                                                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                                                                {{ strtoupper($journal->entry_timeframe) }}
                                                            </span>
                                                        </div>

                                                        <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                                            <p class="text-xs text-gray-500">Entry</p>
                                                            <p class="text-lg font-black text-gray-900">
                                                                {{ $formatNumber($journal->entry_price) }}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </td>

                                                {{-- Fase MA --}}
                                                <td class="px-5 py-5">
                                                    <div class="space-y-3">
                                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $maPhase['badge_class'] }}">
                                                            {{ $maPhase['phase'] }}
                                                        </span>

                                                        <div class="grid grid-cols-1 gap-2 text-xs text-gray-600">
                                                            <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                                                <b>MA200</b>: {{ $formatNumber($journal->ma200_price) }}
                                                                <br>
                                                                Posisi: {{ strtoupper($journal->ma200_position) }}
                                                            </div>

                                                            <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                                                <b>MA20</b>: {{ $formatNumber($journal->ma20_price) }}
                                                                <br>
                                                                Posisi: {{ strtoupper($journal->ma20_position) }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>

                                                {{-- Indikator --}}
                                                <td class="px-5 py-5">
                                                    <div class="grid grid-cols-1 gap-2">
                                                        <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                                            <p class="text-xs text-gray-500">RSI</p>
                                                            <p class="font-black text-gray-900">
                                                                {{ $journal->rsi_value }}
                                                            </p>
                                                            <p class="text-xs text-gray-500">
                                                                Patah: {{ $journal->rsi_break ? 'Ya' : 'Tidak' }}
                                                            </p>
                                                        </div>

                                                        <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                                            <p class="text-xs text-gray-500">Stochastic</p>
                                                            <p class="font-black text-gray-900">
                                                                {{ $journal->stochastic_value }}
                                                            </p>
                                                            <p class="text-xs text-gray-500">
                                                                Patah: {{ $journal->stochastic_break ? 'Ya' : 'Tidak' }}
                                                            </p>
                                                        </div>

                                                        <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                                            <p class="text-xs text-gray-500">Deviasi</p>
                                                            <p class="font-black text-gray-900">
                                                                {{ $formatNumber($journal->stoch_join_deviation) }}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </td>

                                                {{-- Risk Target --}}
                                                <td class="px-5 py-5">
                                                    <div class="space-y-2">
                                                        <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                                            <p class="text-xs text-gray-500">Lot</p>
                                                            <p class="font-black text-gray-900">
                                                                {{ $formatNumber($journal->lot) }}
                                                            </p>
                                                        </div>

                                                        <div class="grid grid-cols-2 gap-2 text-xs">
                                                            <div class="rounded-xl bg-white p-2 ring-1 ring-gray-100">TP1: <b>{{ $formatNumber($journal->tp1) }}</b></div>
                                                            <div class="rounded-xl bg-white p-2 ring-1 ring-gray-100">TP2: <b>{{ $formatNumber($journal->tp2) }}</b></div>
                                                            <div class="rounded-xl bg-white p-2 ring-1 ring-gray-100">TP3: <b>{{ $formatNumber($journal->tp3) }}</b></div>
                                                            <div class="rounded-xl bg-white p-2 ring-1 ring-gray-100">TP4: <b>{{ $formatNumber($journal->tp4) }}</b></div>
                                                            <div class="rounded-xl bg-white p-2 ring-1 ring-gray-100">TP5: <b>{{ $formatNumber($journal->tp5) }}</b></div>
                                                            <div class="rounded-xl bg-white p-2 ring-1 ring-gray-100">TP6: <b>{{ $formatNumber($journal->tp6) }}</b></div>
                                                        </div>

                                                        <div class="grid grid-cols-2 gap-2 text-xs">
                                                            <div class="rounded-xl bg-emerald-50 p-3 text-emerald-700 ring-1 ring-emerald-100">
                                                                Take
                                                                <br>
                                                                <b>{{ $formatNumber($journal->take_profit) }}</b>
                                                            </div>

                                                            <div class="rounded-xl bg-red-50 p-3 text-red-700 ring-1 ring-red-100">
                                                                SL
                                                                <br>
                                                                <b>{{ $formatNumber($journal->stop_loss) }}</b>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>

                                                {{-- Rencana --}}
                                                <td class="px-5 py-5">
                                                    <div class="max-w-sm rounded-2xl border {{ $maPhase['border_class'] }} p-4">
                                                        <div class="flex items-start justify-between gap-3">
                                                            <div>
                                                                <p class="text-xs opacity-80">
                                                                    Sinyal
                                                                </p>
                                                                <p class="font-black">
                                                                    {{ $maPhase['signal'] }}
                                                                </p>
                                                            </div>

                                                            <div class="rounded-xl bg-white/70 px-3 py-2 text-xs font-bold">
                                                                {{ $maPhase['lot_allocation'] }}
                                                            </div>
                                                        </div>

                                                        <p class="mt-3 text-xs">
                                                            {{ $maPhase['action_plan'] }}
                                                        </p>

                                                        <p class="mt-2 text-xs font-semibold">
                                                            {{ $maPhase['target_plan'] }}
                                                        </p>

                                                        <p class="mt-1 text-xs font-semibold">
                                                            {{ $maPhase['stoploss_plan'] }}
                                                        </p>
                                                    </div>
                                                </td>

                                                {{-- Aksi --}}
                                                <td class="px-5 py-5 text-right">
                                                    <form
                                                        method="POST"
                                                        action="{{ route('trading-journals.destroy', $journal) }}"
                                                        onsubmit="return confirm('Hapus catatan jurnal ini? Tindakan ini tidak bisa dibatalkan.')"
                                                    >
                                                        @csrf
                                                        @method('DELETE')

                                                        <button
                                                            type="submit"
                                                            class="rounded-xl bg-red-50 px-4 py-2 text-xs font-bold text-red-700 hover:bg-red-100"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="px-5 py-12 text-center text-gray-500">
                                                    Belum ada jurnal trading.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="mt-6">
                            {{ $journals->links() }}
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const rsiInput = document.getElementById('rsi-value');
            const rsiWarning = document.getElementById('rsi-warning');

            const stochasticInput = document.getElementById('stochastic-value');
            const stochasticWarning = document.getElementById('stochastic-warning');

            const trendInput = document.getElementById('trend-input');
            const ma200Position = document.getElementById('ma200-position');
            const ma20Position = document.getElementById('ma20-position');

            const maPhasePreview = document.getElementById('ma-phase-preview');
            const maPhaseTitle = document.getElementById('ma-phase-title');
            const maPhaseAction = document.getElementById('ma-phase-action');
            const maPhaseLot = document.getElementById('ma-phase-lot');
            const maPhaseSignal = document.getElementById('ma-phase-signal');

            function isNoEntryRange(value) {
                const numberValue = Number(value);

                if (Number.isNaN(numberValue)) {
                    return false;
                }

                return numberValue >= 42 && numberValue <= 62;
            }

            function updateInputState(input, warning) {
                if (!input || !warning) {
                    return;
                }

                if (isNoEntryRange(input.value)) {
                    warning.classList.remove('hidden');
                    input.classList.add('border-red-400', 'bg-red-50', 'focus:border-red-500', 'focus:ring-red-500');
                    input.classList.remove('border-gray-300', 'focus:border-indigo-500', 'focus:ring-indigo-500');
                } else {
                    warning.classList.add('hidden');
                    input.classList.remove('border-red-400', 'bg-red-50', 'focus:border-red-500', 'focus:ring-red-500');
                    input.classList.add('border-gray-300', 'focus:border-indigo-500', 'focus:ring-indigo-500');
                }
            }

            function updateRsiState() {
                updateInputState(rsiInput, rsiWarning);
            }

            function updateStochasticState() {
                updateInputState(stochasticInput, stochasticWarning);
            }

            function analyzeMovingAveragePhase(trend, ma200, ma20) {
                if (!trend || !ma200 || !ma20) {
                    return {
                        phase: 'Lengkapi Trend, MA200, dan MA20',
                        signal: '-',
                        lot: '-',
                        action: 'Sistem akan membaca fase market secara otomatis.',
                        className: 'rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700',
                    };
                }

                if (trend === 'bullish') {
                    if (ma200 === 'atas' && ma20 === 'atas') {
                        return {
                            phase: 'Strong Bullish',
                            signal: 'BUY kuat',
                            lot: '> 70%',
                            action: 'Candle kuat di atas MA20 dan MA200. Sinyal beli kuat karena harga berpotensi naik tajam.',
                            className: 'rounded-2xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-800',
                        };
                    }

                    if (ma200 === 'atas' && ma20 === 'bawah') {
                        return {
                            phase: 'Medium Bullish',
                            signal: 'BUY bertahap',
                            lot: '70% + 30%',
                            action: 'Harga di atas MA200 tetapi di bawah MA20. Boleh BUY bertahap saat candle reject MA200.',
                            className: 'rounded-2xl border border-lime-300 bg-lime-50 p-4 text-sm text-lime-800',
                        };
                    }

                    if (ma200 === 'bawah' && ma20 === 'atas') {
                        return {
                            phase: 'Weak Bullish',
                            signal: 'BUY kecil / konservatif',
                            lot: '30% atau minimal 50% setelah kuat di atas MA200',
                            action: 'Harga di atas MA20 tetapi di bawah MA200. Jangan overlot BUY di area MA20.',
                            className: 'rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800',
                        };
                    }

                    return {
                        phase: 'Bullish Belum Valid',
                        signal: 'Tunggu konfirmasi',
                        lot: '0%',
                        action: 'Trend bullish belum valid karena candle masih di bawah MA20 dan MA200.',
                        className: 'rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700',
                    };
                }

                if (trend === 'bearish') {
                    if (ma200 === 'bawah' && ma20 === 'bawah') {
                        return {
                            phase: 'Strong Bearish',
                            signal: 'SELL kuat',
                            lot: '> 70%',
                            action: 'Candle kuat di bawah MA20 dan MA200. Sinyal jual kuat karena harga berpotensi turun tajam.',
                            className: 'rounded-2xl border border-red-300 bg-red-50 p-4 text-sm text-red-800',
                        };
                    }

                    if (ma200 === 'bawah' && ma20 === 'atas') {
                        return {
                            phase: 'Medium Bearish',
                            signal: 'SELL bertahap',
                            lot: '70% + 30%',
                            action: 'Harga di bawah MA200 tetapi di atas MA20. Boleh SELL bertahap saat candle reject MA200.',
                            className: 'rounded-2xl border border-orange-300 bg-orange-50 p-4 text-sm text-orange-800',
                        };
                    }

                    if (ma200 === 'atas' && ma20 === 'bawah') {
                        return {
                            phase: 'Weak Bearish',
                            signal: 'SELL kecil / konservatif',
                            lot: '30% atau minimal 50% setelah kuat di bawah MA200',
                            action: 'Harga di bawah MA20 tetapi di atas MA200. Jangan overlot SELL di area MA20.',
                            className: 'rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800',
                        };
                    }

                    return {
                        phase: 'Bearish Belum Valid',
                        signal: 'Tunggu konfirmasi',
                        lot: '0%',
                        action: 'Trend bearish belum valid karena candle masih di atas MA20 dan MA200.',
                        className: 'rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700',
                    };
                }

                return {
                    phase: 'Tidak Diketahui',
                    signal: '-',
                    lot: '-',
                    action: 'Data belum lengkap.',
                    className: 'rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700',
                };
            }

            function updateMovingAveragePreview() {
                if (!trendInput || !ma200Position || !ma20Position || !maPhasePreview) {
                    return;
                }

                const analysis = analyzeMovingAveragePhase(
                    trendInput.value,
                    ma200Position.value,
                    ma20Position.value
                );

                maPhasePreview.className = analysis.className;
                maPhaseTitle.textContent = analysis.phase;
                maPhaseAction.textContent = analysis.action;
                maPhaseLot.textContent = analysis.lot;
                maPhaseSignal.textContent = analysis.signal;
            }

            updateRsiState();
            updateStochasticState();
            updateMovingAveragePreview();

            if (rsiInput) {
                rsiInput.addEventListener('input', updateRsiState);
            }

            if (stochasticInput) {
                stochasticInput.addEventListener('input', updateStochasticState);
            }

            if (trendInput) {
                trendInput.addEventListener('change', updateMovingAveragePreview);
            }

            if (ma200Position) {
                ma200Position.addEventListener('change', updateMovingAveragePreview);
            }

            if (ma20Position) {
                ma20Position.addEventListener('change', updateMovingAveragePreview);
            }
        });
    </script>
</x-app-layout>
