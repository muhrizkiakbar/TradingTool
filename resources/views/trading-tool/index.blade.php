<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-bold leading-tight text-gray-800">
                Trading Target Tool
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Kalkulator target profit untuk Scalping, Intraday, dan Swing.
            </p>
        </div>
    </x-slot>

    @php
        $selectedMode = old('mode', $mode ?? 'scalping');
        $selectedPosition = old('position', $position ?? 'buy');
        $priceValue = old('price', $price ?? '');
        $stddevValue = old('stddev', $stddev ?? '');
        $targets = $targets ?? [];

        $hasTargets = count($targets) > 0;
        $isBuy = $selectedPosition === 'buy';

        $modeLabel = $selectedMode === 'scalping' ? 'Scalping' : 'Intraday / Swing';
        $positionLabel = strtoupper($selectedPosition);
    @endphp

    <div class="min-h-screen bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

                {{-- FORM --}}
                <div class="lg:col-span-1">
                    <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">
                                Input Perhitungan
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Masukkan mode, posisi, harga sekarang, dan STDDev jika menggunakan mode Scalping.
                            </p>
                        </div>

                        <form method="POST" action="{{ route('trading-tool.calculate') }}" class="mt-6">
                            @csrf

                            {{-- MODE --}}
                            <div>
                                <label for="mode" class="block text-sm font-semibold text-gray-700">
                                    Mode
                                </label>

                                <select
                                    id="mode"
                                    name="mode"
                                    class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Pilih Mode</option>
                                    <option value="scalping" @selected($selectedMode === 'scalping')>
                                        Scalping
                                    </option>
                                    <option value="intraday_swing" @selected($selectedMode === 'intraday_swing')>
                                        Intraday / Swing
                                    </option>
                                </select>

                                @error('mode')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- POSITION --}}
                            <div class="mt-5">
                                <label class="block text-sm font-semibold text-gray-700">
                                    Posisi
                                </label>

                                <div class="mt-2 grid grid-cols-2 gap-3">
                                    <label
                                        class="flex cursor-pointer items-center justify-center rounded-xl border px-4 py-3 text-sm font-semibold transition {{ $selectedPosition === 'buy' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}"
                                    >
                                        <input
                                            type="radio"
                                            name="position"
                                            value="buy"
                                            class="mr-2 text-emerald-600 focus:ring-emerald-500"
                                            @checked($selectedPosition === 'buy')
                                        >
                                        Buy
                                    </label>

                                    <label
                                        class="flex cursor-pointer items-center justify-center rounded-xl border px-4 py-3 text-sm font-semibold transition {{ $selectedPosition === 'sell' ? 'border-red-500 bg-red-50 text-red-700' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}"
                                    >
                                        <input
                                            type="radio"
                                            name="position"
                                            value="sell"
                                            class="mr-2 text-red-600 focus:ring-red-500"
                                            @checked($selectedPosition === 'sell')
                                        >
                                        Sell
                                    </label>
                                </div>

                                @error('position')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- PRICE --}}
                            <div class="mt-5">
                                <label for="price" class="block text-sm font-semibold text-gray-700">
                                    Harga Sekarang
                                </label>

                                <input
                                    id="price"
                                    type="text"
                                    name="price"
                                    inputmode="decimal"
                                    value="{{ $priceValue }}"
                                    placeholder="Contoh: 12500 atau 12500.75"
                                    class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                <p class="mt-1 text-xs text-gray-500">
                                    Tanpa koma dan maksimal 2 angka desimal. Contoh: 12500.75
                                </p>

                                @error('price')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- STDDEV --}}
                            <div class="mt-5 {{ $selectedMode !== 'scalping' ? 'hidden' : '' }}" id="stddev-wrapper">
                                <label for="stddev" class="block text-sm font-semibold text-gray-700">
                                    Nilai STDDev
                                </label>

                                <input
                                    id="stddev"
                                    type="text"
                                    name="stddev"
                                    inputmode="decimal"
                                    value="{{ $stddevValue }}"
                                    placeholder="Contoh: 15.5"
                                    class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >

                                <p class="mt-1 text-xs text-gray-500">
                                    Wajib diisi hanya untuk mode Scalping.
                                </p>

                                @error('stddev')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- BUTTON --}}
                            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <button
                                    type="submit"
                                    class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                                >
                                    Hitung Target
                                </button>

                                <a
                                    href="{{ route('trading-tool.index') }}"
                                    class="rounded-xl border border-gray-300 bg-white px-5 py-3 text-center text-sm font-bold text-gray-700 shadow-sm transition hover:bg-gray-50"
                                >
                                    Reset
                                </a>
                            </div>
                        </form>

                        {{-- CATATAN --}}
                        <div class="mt-6 rounded-2xl bg-amber-50 p-5 text-sm text-amber-800 ring-1 ring-amber-100">
                            <p class="font-semibold">
                                Catatan
                            </p>

                            <p class="mt-1">
                                Untuk harga diambil dari harga terbaru berdasarkan stochastic yang bergabungan.
                            </p>

                            <ul class="mt-2 list-disc space-y-1 pl-5">
                                <li>
                                    Pastikan tidak entry di antara 42-62.
                                </li>
                                <li>
                                    Tunggu Stochastic patah lalu entry.
                                </li>
                                <li>
                                    Pada <b>Timeframe 15Menit</b> tunggu Stochastic patah dan RSI tidak berada di 42-62.
                                </li>
                                <li>
                                    Pada <b>Timeframe 15Menit</b> pastikan <b>RSI PATAH</b>. Kemudian cek di tf 5 menit, jika Stochastic dan RSI juga patah maka entry.
                                </li>
                            </ul>

                        </div>
                    </div>
                </div>

                {{-- RESULT --}}
                <div class="lg:col-span-2">
                    <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">
                                    Hasil Target Profit
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Hasil akan muncul setelah Anda menekan tombol Hitung Target.
                                </p>
                            </div>

                            @if ($hasTargets)
                                <div class="rounded-2xl bg-slate-50 px-4 py-3 text-sm ring-1 ring-slate-100">
                                    <div class="text-gray-500">
                                        Ringkasan
                                    </div>
                                    <div class="mt-1 font-bold text-gray-900">
                                        {{ $modeLabel }} - {{ $positionLabel }}
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if ($hasTargets)
                            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                @foreach ($targets as $target)
                                    <div class="rounded-2xl border border-gray-100 bg-slate-50 p-5">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <p class="text-sm font-semibold text-gray-500">
                                                    {{ $target['label'] }}
                                                </p>

                                                <p class="mt-2 text-3xl font-black text-gray-900">
                                                    {{ $target['price'] }}
                                                </p>
                                            </div>

                                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl {{ $isBuy ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                                {{ $isBuy ? '↑' : '↓' }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-6 rounded-2xl bg-gray-50 p-5 ring-1 ring-gray-100">
                                <p class="text-sm font-semibold text-gray-700">
                                    Detail Input
                                </p>

                                <div class="mt-3 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                                    <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                        <div class="text-gray-500">
                                            Mode
                                        </div>
                                        <div class="mt-1 font-bold text-gray-900">
                                            {{ $modeLabel }}
                                        </div>
                                    </div>

                                    <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                        <div class="text-gray-500">
                                            Posisi
                                        </div>
                                        <div class="mt-1 font-bold text-gray-900">
                                            {{ $positionLabel }}
                                        </div>
                                    </div>

                                    <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                        <div class="text-gray-500">
                                            Harga Sekarang
                                        </div>
                                        <div class="mt-1 font-bold text-gray-900">
                                            {{ $priceValue }}
                                        </div>
                                    </div>

                                    @if ($selectedMode === 'scalping')
                                        <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                            <div class="text-gray-500">
                                                STDDev
                                            </div>
                                            <div class="mt-1 font-bold text-gray-900">
                                                {{ $stddevValue }}
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="mt-6 flex min-h-[320px] items-center justify-center rounded-3xl border-2 border-dashed border-gray-200 bg-slate-50 p-8 text-center">
                                <div>
                                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-white text-2xl shadow-sm">
                                        📈
                                    </div>

                                    <h4 class="mt-4 text-lg font-bold text-gray-900">
                                        Belum ada hasil
                                    </h4>

                                    <p class="mt-2 max-w-md text-sm text-gray-500">
                                        Pilih mode, posisi Buy/Sell, masukkan harga sekarang, lalu klik Hitung Target.
                                    </p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- FORMULA INFO --}}
                    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                            <h4 class="font-bold text-gray-900">
                                Formula Scalping
                            </h4>

                            <div class="mt-4 space-y-2 text-sm text-gray-600">
                                <p>
                                    Buy: TP = Harga + STDDev bertingkat sampai TP6.
                                </p>
                                <p>
                                    Sell: TP = Harga - STDDev bertingkat sampai TP6.
                                </p>
                            </div>
                        </div>

                        <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                            <h4 class="font-bold text-gray-900">
                                Formula Intraday / Swing
                            </h4>

                            <div class="mt-4 space-y-2 text-sm text-gray-600">
                                <p>
                                    Buy: Harga + 68, +95, +144, +480.
                                </p>
                                <p>
                                    Sell: Harga - 68, -95, -144, -480.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modeInput = document.getElementById('mode');
            const stddevWrapper = document.getElementById('stddev-wrapper');

            function toggleStddev() {
                if (modeInput.value === 'scalping') {
                    stddevWrapper.classList.remove('hidden');
                } else {
                    stddevWrapper.classList.add('hidden');
                }
            }

            toggleStddev();

            modeInput.addEventListener('change', toggleStddev);
        });
    </script>
</x-app-layout>
