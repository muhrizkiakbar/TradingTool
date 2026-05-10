<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-bold leading-tight text-gray-800">
                StdDev + Stochastic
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

                        <form
                            id="trading-form"
                            method="POST"
                            action="{{ route('trading-tool.stddev.calculate') }}"
                            class="mt-6"
                        >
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

                                <p data-error-field="mode" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                            </div>

                            {{-- POSITION --}}
                            <div class="mt-5">
                                <label class="block text-sm font-semibold text-gray-700">
                                    Posisi
                                </label>

                                <div class="mt-2 grid grid-cols-2 gap-3">
                                    <label
                                        id="buy-label"
                                        class="flex cursor-pointer items-center justify-center rounded-xl border px-4 py-3 text-sm font-semibold transition {{ $selectedPosition === 'buy' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}"
                                    >
                                        <input
                                            id="position-buy"
                                            type="radio"
                                            name="position"
                                            value="buy"
                                            class="mr-2 text-emerald-600 focus:ring-emerald-500"
                                            @checked($selectedPosition === 'buy')
                                        >
                                        Buy
                                    </label>

                                    <label
                                        id="sell-label"
                                        class="flex cursor-pointer items-center justify-center rounded-xl border px-4 py-3 text-sm font-semibold transition {{ $selectedPosition === 'sell' ? 'border-red-500 bg-red-50 text-red-700' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}"
                                    >
                                        <input
                                            id="position-sell"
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

                                <p data-error-field="position" class="mt-2 hidden text-sm font-medium text-red-600"></p>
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

                                <p data-error-field="price" class="mt-2 hidden text-sm font-medium text-red-600"></p>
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

                                <p data-error-field="stddev" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                            </div>

                            {{-- BUTTON --}}
                            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <button
                                    id="calculate-button"
                                    type="submit"
                                    class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                                >
                                    Hitung Target
                                </button>

                                <a
                                    href="{{ route('trading-tool.stddev.index') }}"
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
                                    Pada <b>Timeframe 15 Menit</b> tunggu Stochastic patah dan RSI tidak berada di 42-62.
                                </li>
                                <li>
                                    Pada <b>Timeframe 15 Menit</b> pastikan <b>RSI PATAH</b>. Kemudian cek di TF 5 menit, jika Stochastic dan RSI juga patah maka entry.
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- RESULT --}}
                <div class="lg:col-span-2">
                    <div id="result-card" class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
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
            const form = document.getElementById('trading-form');
            const modeInput = document.getElementById('mode');
            const stddevWrapper = document.getElementById('stddev-wrapper');
            const stddevInput = document.getElementById('stddev');
            const resultCard = document.getElementById('result-card');
            const calculateButton = document.getElementById('calculate-button');

            const buyInput = document.getElementById('position-buy');
            const sellInput = document.getElementById('position-sell');
            const buyLabel = document.getElementById('buy-label');
            const sellLabel = document.getElementById('sell-label');

            function toggleStddev() {
                if (modeInput.value === 'scalping') {
                    stddevWrapper.classList.remove('hidden');
                    stddevInput.removeAttribute('disabled');
                } else {
                    stddevWrapper.classList.add('hidden');
                    stddevInput.setAttribute('disabled', 'disabled');
                }
            }

            function updatePositionStyle() {
                if (buyInput.checked) {
                    buyLabel.className = 'flex cursor-pointer items-center justify-center rounded-xl border px-4 py-3 text-sm font-semibold transition border-emerald-500 bg-emerald-50 text-emerald-700';
                    sellLabel.className = 'flex cursor-pointer items-center justify-center rounded-xl border px-4 py-3 text-sm font-semibold transition border-gray-300 bg-white text-gray-700 hover:bg-gray-50';
                }

                if (sellInput.checked) {
                    sellLabel.className = 'flex cursor-pointer items-center justify-center rounded-xl border px-4 py-3 text-sm font-semibold transition border-red-500 bg-red-50 text-red-700';
                    buyLabel.className = 'flex cursor-pointer items-center justify-center rounded-xl border px-4 py-3 text-sm font-semibold transition border-gray-300 bg-white text-gray-700 hover:bg-gray-50';
                }
            }

            function clearErrors() {
                document.querySelectorAll('[data-error-field]').forEach(function (element) {
                    element.textContent = '';
                    element.classList.add('hidden');
                });
            }

            function showErrors(errors) {
                Object.keys(errors).forEach(function (field) {
                    const errorElement = document.querySelector(`[data-error-field="${field}"]`);

                    if (errorElement) {
                        errorElement.textContent = errors[field][0];
                        errorElement.classList.remove('hidden');
                    }
                });
            }

            function escapeHtml(value) {
                return String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function getDeviationAnalysis(data) {
                if (data.mode !== 'scalping') {
                    return '';
                }

                const stddev = Number.parseFloat(data.stddev);

                if (Number.isNaN(stddev)) {
                    return '';
                }

                if (stddev >= 5 && stddev <= 15) {
                    return `
                        <div class="mt-6 rounded-2xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-800">
                            <p class="font-bold">
                                Analisis Deviasi
                            </p>
                            <p class="mt-1">
                                Nilai STDDev berada di antara <b>5 - 15</b>. Area perhatian ada pada <b>TP2, TP4, dan TP6</b>.
                                Target berpotensi mencapai <b>TP2</b> atau TP lanjutan, namun tetap tunggu konfirmasi Stochastic dan RSI.
                            </p>
                        </div>
                    `;
                }

                if (stddev > 15) {
                    return `
                        <div class="mt-6 rounded-2xl border border-emerald-300 bg-emerald-50 p-5 text-sm text-emerald-800">
                            <p class="font-bold">
                                Analisis Deviasi
                            </p>
                            <p class="mt-1">
                                Nilai STDDev lebih dari <b>15</b>. Area perhatian ada pada <b>TP2, TP4, dan TP6</b>,
                                dengan kecenderungan kuat minimal menuju <b>TP2</b>.
                            </p>
                        </div>
                    `;
                }

                return `
                    <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-5 text-sm text-slate-700">
                        <p class="font-bold">
                            Analisis Deviasi
                        </p>
                        <p class="mt-1">
                            Nilai STDDev masih di bawah <b>5</b>. Pergerakan target cenderung lebih pendek,
                            utamakan konfirmasi tambahan sebelum entry.
                        </p>
                    </div>
                `;
            }

            function getTargetCardClass(target, data) {
                const baseClass = 'rounded-2xl border p-5';
                const defaultClass = `${baseClass} border-gray-100 bg-slate-50`;

                if (data.mode !== 'scalping') {
                    return defaultClass;
                }

                const stddev = Number.parseFloat(data.stddev);

                if (Number.isNaN(stddev)) {
                    return defaultClass;
                }

                const highlightedTargets = ['TP2', 'TP4', 'TP6'];

                if (!highlightedTargets.includes(target.label)) {
                    return defaultClass;
                }

                if (stddev >= 5 && stddev <= 15) {
                    return `${baseClass} border-amber-400 bg-amber-50`;
                }

                if (stddev > 15) {
                    return `${baseClass} border-emerald-500 bg-emerald-50`;
                }

                return defaultClass;
            }

            function renderResults(data) {
                const isBuy = data.position === 'buy';
                const arrow = isBuy ? '↑' : '↓';

                const arrowClass = isBuy
                    ? 'bg-emerald-100 text-emerald-700'
                    : 'bg-red-100 text-red-700';

                const deviationAnalysis = getDeviationAnalysis(data);

                const targetCards = data.targets.map(function (target) {
                    const cardClass = getTargetCardClass(target, data);

                    return `
                        <div class="${cardClass}">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-semibold text-gray-500">
                                        ${escapeHtml(target.label)}
                                    </p>

                                    <p class="mt-2 text-3xl font-black text-gray-900">
                                        ${escapeHtml(target.price)}
                                    </p>
                                </div>

                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl ${arrowClass}">
                                    ${arrow}
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');

                const stddevDetail = data.mode === 'scalping'
                    ? `
                        <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                            <div class="text-gray-500">
                                STDDev
                            </div>
                            <div class="mt-1 font-bold text-gray-900">
                                ${escapeHtml(data.stddev)}
                            </div>
                        </div>
                    `
                    : '';

                resultCard.innerHTML = `
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">
                                Hasil Target Profit
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Target berhasil dihitung tanpa reload halaman.
                            </p>
                        </div>

                        <div class="rounded-2xl bg-slate-50 px-4 py-3 text-sm ring-1 ring-slate-100">
                            <div class="text-gray-500">
                                Ringkasan
                            </div>
                            <div class="mt-1 font-bold text-gray-900">
                                ${escapeHtml(data.mode_label)} - ${escapeHtml(data.position_label)}
                            </div>
                        </div>
                    </div>

                    ${deviationAnalysis}

                    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        ${targetCards}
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
                                    ${escapeHtml(data.mode_label)}
                                </div>
                            </div>

                            <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                <div class="text-gray-500">
                                    Posisi
                                </div>
                                <div class="mt-1 font-bold text-gray-900">
                                    ${escapeHtml(data.position_label)}
                                </div>
                            </div>

                            <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                <div class="text-gray-500">
                                    Harga Sekarang
                                </div>
                                <div class="mt-1 font-bold text-gray-900">
                                    ${escapeHtml(data.price)}
                                </div>
                            </div>

                            ${stddevDetail}
                        </div>
                    </div>
                `;
            }

            async function submitCalculation(event) {
                event.preventDefault();

                clearErrors();

                calculateButton.disabled = true;
                calculateButton.textContent = 'Menghitung...';
                calculateButton.classList.add('opacity-70', 'cursor-not-allowed');

                const formData = new FormData(form);

                if (modeInput.value !== 'scalping') {
                    formData.delete('stddev');
                }

                const csrfToken = form.querySelector('input[name="_token"]').value;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });

                    const contentType = response.headers.get('content-type') || '';

                    if (!contentType.includes('application/json')) {
                        const htmlText = await response.text();

                        console.error('Server mengembalikan HTML, bukan JSON:');
                        console.error(htmlText.substring(0, 1500));

                        alert('Server mengembalikan HTML, bukan JSON. Cek console browser atau Laravel log.');
                        return;
                    }

                    const result = await response.json();

                    if (response.status === 401 || response.status === 419) {
                        alert('Sesi login atau CSRF sudah expired. Silakan refresh halaman lalu login ulang.');
                        return;
                    }

                    if (response.status === 422) {
                        showErrors(result.errors || {});
                        return;
                    }

                    if (!response.ok) {
                        alert(result.message || 'Terjadi kesalahan saat menghitung target.');
                        return;
                    }

                    if (!result.success) {
                        alert(result.message || 'Gagal menghitung target.');
                        return;
                    }

                    renderResults(result.data);
                } catch (error) {
                    alert('Gagal menghubungi server. Silakan coba lagi.');
                    console.error(error);
                } finally {
                    calculateButton.disabled = false;
                    calculateButton.textContent = 'Hitung Target';
                    calculateButton.classList.remove('opacity-70', 'cursor-not-allowed');
                }
            }

            toggleStddev();
            updatePositionStyle();

            modeInput.addEventListener('change', function () {
                toggleStddev();
                clearErrors();
            });

            buyInput.addEventListener('change', function () {
                updatePositionStyle();
                clearErrors();
            });

            sellInput.addEventListener('change', function () {
                updatePositionStyle();
                clearErrors();
            });

            form.addEventListener('submit', submitCalculation);
        });
    </script>
</x-app-layout>
