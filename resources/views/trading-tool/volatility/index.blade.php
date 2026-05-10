<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-bold leading-tight text-gray-800">
                📊 Volatility Trading Tool (Pada Saat Close Market (Sabtu/Minggu))
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Kalkulator volatilitas berdasarkan ATR + Bollinger Bands | Demand/Supply Zone
            </p>
        </div>
    </x-slot>

    @php
        $selectedMode = old('mode', $mode ?? 'scalping');
        $selectedPosition = old('position', $position ?? 'buy');
        $priceValue = old('price', $price ?? '');
        $atrValue = old('atr', $atr ?? '');
        $baValue = old('ba', $ba ?? '');
        $bbValue = old('bb', $bb ?? '');
        $btValue = old('bt', $bt ?? '');
        $selectedTimeframe = old('timeframe', $timeframe ?? '15m');
        $results = $results ?? null;
        $hasResults = $results && count($results) > 0;
        $isBuy = $selectedPosition === 'buy';
    @endphp

    <div class="min-h-screen bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

                {{-- FORM --}}
                <div class="lg:col-span-1">
                    <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">
                                Input Perhitungan Volatilitas
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Masukkan data dari indikator Bollinger Bands dan ATR.
                            </p>
                        </div>

                        <form id="volatility-form" method="POST" action="{{ route('trading-tool.volatility.calculate') }}" class="mt-6">
                            @csrf

                            {{-- MODE TRADING --}}
                            <div>
                                <label for="mode" class="block text-sm font-semibold text-gray-700">
                                    Mode Trading
                                </label>
                                <select id="mode" name="mode" class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Pilih Mode</option>
                                    <option value="scalping" @selected($selectedMode === 'scalping')>⚡ Scalping (Target 30-130 pips)</option>
                                    <option value="intraday" @selected($selectedMode === 'intraday')>📅 Intraday (Target 70-170 pips)</option>
                                    <option value="longterm" @selected($selectedMode === 'longterm')>📈 Long Term (Target 170-300+ pips)</option>
                                </select>
                                <p data-error-field="mode" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                            </div>

                            {{-- TIMEFRAME --}}
                            <div class="mt-5">
                                <label for="timeframe" class="block text-sm font-semibold text-gray-700">
                                    Timeframe Referensi
                                </label>
                                <select id="timeframe" name="timeframe" class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="15m" @selected($selectedTimeframe === '15m')>⏱️ 15 Menit (Jangka Pendek - Scalping)</option>
                                    <option value="1h" @selected($selectedTimeframe === '1h')>🕐 1 Jam (Jangka Menengah - Intraday)</option>
                                    <option value="4h" @selected($selectedTimeframe === '4h')>🕓 4 Jam (Jangka Panjang - Swing)</option>
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Pilih timeframe sebagai acuan perhitungan demand/supply zone</p>
                                <p data-error-field="timeframe" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                            </div>

                            {{-- POSITION --}}
                            <div class="mt-5">
                                <label class="block text-sm font-semibold text-gray-700">Posisi Rencana</label>
                                <div class="mt-2 grid grid-cols-2 gap-3">
                                    <label id="buy-label" class="flex cursor-pointer items-center justify-center rounded-xl border px-4 py-3 text-sm font-semibold transition {{ $selectedPosition === 'buy' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                                        <input id="position-buy" type="radio" name="position" value="buy" class="mr-2 text-emerald-600 focus:ring-emerald-500" @checked($selectedPosition === 'buy')>
                                        🟢 Buy (Long)
                                    </label>
                                    <label id="sell-label" class="flex cursor-pointer items-center justify-center rounded-xl border px-4 py-3 text-sm font-semibold transition {{ $selectedPosition === 'sell' ? 'border-red-500 bg-red-50 text-red-700' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                                        <input id="position-sell" type="radio" name="position" value="sell" class="mr-2 text-red-600 focus:ring-red-500" @checked($selectedPosition === 'sell')>
                                        🔻 Sell (Short)
                                    </label>
                                </div>
                                <p data-error-field="position" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                            </div>

                            {{-- PRICE --}}
                            <div class="mt-5">
                                <label for="price" class="block text-sm font-semibold text-gray-700">
                                    Harga Sekarang (Close)
                                </label>
                                <input id="price" type="text" name="price" inputmode="decimal" value="{{ $priceValue }}" placeholder="Contoh: 4613" class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <p class="mt-1 text-xs text-gray-500">Harga close terbaru dari chart.</p>
                                <p data-error-field="price" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                            </div>

                            {{-- ATR --}}
                            <div class="mt-5">
                                <label for="atr" class="block text-sm font-semibold text-gray-700">
                                    Nilai ATR (Average True Range)
                                </label>
                                <input id="atr" type="text" name="atr" inputmode="decimal" value="{{ $atrValue }}" placeholder="Contoh: 7.41" class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <p class="mt-1 text-xs text-gray-500">Nilai ATR dari indikator (bisa dibulatkan).</p>
                                <p data-error-field="atr" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                            </div>

                            {{-- BOLLINGER BANDS --}}
                            <div class="mt-5 grid grid-cols-3 gap-3">
                                <div>
                                    <label for="ba" class="block text-xs font-semibold text-gray-700">Bollinger Atas (BA)</label>
                                    <input id="ba" type="text" name="ba" inputmode="decimal" value="{{ $baValue }}" placeholder="4646" class="mt-1 w-full rounded-xl border-gray-300 text-sm shadow-sm">
                                    <p data-error-field="ba" class="mt-1 hidden text-xs text-red-600"></p>
                                </div>
                                <div>
                                    <label for="bt" class="block text-xs font-semibold text-gray-700">Bollinger Tengah (BT)</label>
                                    <input id="bt" type="text" name="bt" inputmode="decimal" value="{{ $btValue }}" placeholder="4625" class="mt-1 w-full rounded-xl border-gray-300 text-sm shadow-sm">
                                    <p data-error-field="bt" class="mt-1 hidden text-xs text-red-600"></p>
                                </div>
                                <div>
                                    <label for="bb" class="block text-xs font-semibold text-gray-700">Bollinger Bawah (BB)</label>
                                    <input id="bb" type="text" name="bb" inputmode="decimal" value="{{ $bbValue }}" placeholder="4603" class="mt-1 w-full rounded-xl border-gray-300 text-sm shadow-sm">
                                    <p data-error-field="bb" class="mt-1 hidden text-xs text-red-600"></p>
                                </div>
                            </div>

                            {{-- BUTTON --}}
                            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <button id="calculate-button" type="submit" class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700">
                                    📊 Hitung Volatilitas
                                </button>
                                <a href="{{ route('trading-tool.volatility.index') }}" class="rounded-xl border border-gray-300 bg-white px-5 py-3 text-center text-sm font-bold text-gray-700 shadow-sm transition hover:bg-gray-50">
                                    🔄 Reset
                                </a>
                            </div>
                        </form>

                        {{-- PANDUAN SINGKAT --}}
                        <div class="mt-6 rounded-2xl bg-indigo-50 p-4 text-sm text-indigo-800">
                            <p class="font-semibold">📖 Panduan Mengambil Data</p>
                            <ul class="mt-2 list-inside list-disc space-y-1 text-xs">
                                <li><strong>BA:</strong> Upper Bollinger Band (garis atas)</li>
                                <li><strong>BT:</strong> Middle Bollinger Band (garis tengah/MA20)</li>
                                <li><strong>BB:</strong> Lower Bollinger Band (garis bawah)</li>
                                <li><strong>ATR:</strong> Average True Range (period 14)</li>
                                <li><strong>Harga Close:</strong> Harga penutupan terbaru</li>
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
                                    Hasil Analisis Volatilitas
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Hasil akan muncul setelah Anda mengisi form dan menekan tombol Hitung.
                                </p>
                            </div>
                        </div>

                        <div id="result-placeholder" class="mt-6 flex min-h-[400px] items-center justify-center rounded-3xl border-2 border-dashed border-gray-200 bg-slate-50 p-8 text-center">
                            <div>
                                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-white text-2xl shadow-sm">📊</div>
                                <h4 class="mt-4 text-lg font-bold text-gray-900">Belum ada hasil</h4>
                                <p class="mt-2 max-w-md text-sm text-gray-500">Masukkan data Bollinger Bands, ATR, dan harga, lalu klik Hitung Volatilitas.</p>
                            </div>
                        </div>
                    </div>

                    {{-- FORMULA INFO --}}
                    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                            <h4 class="font-bold text-gray-900">🧮 Rumus Titik Volatil</h4>
                            <div class="mt-4 space-y-2 text-sm text-gray-600">
                                <p><strong>VA1</strong> = Harga + ATR</p>
                                <p><strong>VA2 (High Volatile)</strong> = Harga + (2 × ATR)</p>
                                <p><strong>VB1</strong> = Harga - ATR</p>
                                <p><strong>VB2 (Low Volatile)</strong> = Harga - (2 × ATR)</p>
                            </div>
                        </div>

                        <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                            <h4 class="font-bold text-gray-900">📈 Klasifikasi ATR</h4>
                            <div class="mt-4 space-y-1 text-xs text-gray-600">
                                <p><strong class="text-amber-600">Low Volatil (&lt;30):</strong> 1-5 (very weak), 5-10 (medium), 15-20 (strong) → cenderung BEARISH</p>
                                <p><strong class="text-red-600">High Volatil (&gt;30):</strong> 25-35 (weak), 40-50 (medium), &gt;50 (strong) → cenderung BULLISH</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('volatility-form');
            const resultCard = document.getElementById('result-card');
            const calculateButton = document.getElementById('calculate-button');
            const resultPlaceholder = document.getElementById('result-placeholder');

            const buyInput = document.getElementById('position-buy');
            const sellInput = document.getElementById('position-sell');
            const buyLabel = document.getElementById('buy-label');
            const sellLabel = document.getElementById('sell-label');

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

            function getVolatilityColor(volClass) {
                const colors = {
                    'very_low': 'gray',
                    'low': 'amber',
                    'medium_low': 'amber',
                    'strong_low': 'orange',
                    'weak_high': 'orange',
                    'medium_high': 'red',
                    'strong_high': 'red'
                };
                return colors[volClass.class] || 'gray';
            }

            function renderResults(data) {
                const isBuy = data.position === 'buy';
                const arrow = isBuy ? '↑' : '↓';
                const volColor = getVolatilityColor(data.volatility_class);

                let volColorClass = '';
                if (volColor === 'emerald') volColorClass = 'border-emerald-500 bg-emerald-50';
                else if (volColor === 'red') volColorClass = 'border-red-500 bg-red-50';
                else if (volColor === 'amber') volColorClass = 'border-amber-500 bg-amber-50';
                else if (volColor === 'orange') volColorClass = 'border-orange-500 bg-orange-50';
                else volColorClass = 'border-gray-500 bg-gray-50';

                // Target Cards
                const targetCards = data.targets.map(function (target) {
                    return `
                        <div class="rounded-2xl border border-gray-100 bg-gradient-to-br from-slate-50 to-white p-3 text-center transition hover:shadow-md">
                            <p class="text-xs font-semibold text-gray-500">${escapeHtml(target.label)}</p>
                            <p class="text-sm text-emerald-600 font-mono font-bold">${escapeHtml(target.pips)} pips</p>
                            <p class="mt-1 text-base font-black text-gray-900">${escapeHtml(target.price)}</p>
                            <p class="mt-1 text-[10px] text-gray-400">${escapeHtml(target.description)}</p>
                            <div class="mt-2 flex justify-center">
                                <div class="flex h-8 w-8 items-center justify-center rounded-xl ${isBuy ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'}">
                                    ${arrow}
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');

                // Demand Zones
                const demandZonesHtml = data.demand_zones.map(function (zone) {
                    return `
                        <div class="rounded-lg bg-emerald-50 p-2 text-center">
                            <div class="font-mono font-bold text-emerald-700">${zone.level}</div>
                            <div class="text-xs text-gray-500">${zone.timeframe}</div>
                            <div class="text-xs text-emerald-600 mt-1">${zone.description}</div>
                        </div>
                    `;
                }).join('');

                // Supply Zones
                const supplyZonesHtml = data.supply_zones.map(function (zone) {
                    return `
                        <div class="rounded-lg bg-red-50 p-2 text-center">
                            <div class="font-mono font-bold text-red-700">${zone.level}</div>
                            <div class="text-xs text-gray-500">${zone.timeframe}</div>
                            <div class="text-xs text-red-600 mt-1">${zone.description}</div>
                        </div>
                    `;
                }).join('');

                resultCard.innerHTML = `
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">Hasil Analisis Volatilitas</h3>
                            <p class="mt-1 text-sm text-gray-500">Berdasarkan data yang Anda masukkan</p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 px-4 py-3 text-sm ring-1 ring-slate-100">
                            <div class="text-gray-500">Ringkasan</div>
                            <div class="mt-1 font-bold text-gray-900">${escapeHtml(data.mode_label)} - ${escapeHtml(data.position_label)}</div>
                            <div class="text-xs text-gray-400">${escapeHtml(data.timeframe_label)}</div>
                        </div>
                    </div>

                    <div class="mt-6">
                        {{-- TITIK VOLATIL --}}
                        <div class="mb-4 rounded-2xl bg-slate-50 p-4">
                            <h4 class="font-bold text-gray-700">📍 Titik Volatil</h4>
                            <div class="mt-2 grid grid-cols-4 gap-2 text-center">
                                <div class="rounded-lg bg-white p-2"><span class="text-xs text-gray-500">VA2 (High)</span><br><span class="font-mono font-bold text-red-600">${data.va2}</span></div>
                                <div class="rounded-lg bg-white p-2"><span class="text-xs text-gray-500">VA1</span><br><span class="font-mono font-bold text-orange-600">${data.va1}</span></div>
                                <div class="rounded-lg bg-white p-2"><span class="text-xs text-gray-500">VB1</span><br><span class="font-mono font-bold text-orange-600">${data.vb1}</span></div>
                                <div class="rounded-lg bg-white p-2"><span class="text-xs text-gray-500">VB2 (Low)</span><br><span class="font-mono font-bold text-emerald-600">${data.vb2}</span></div>
                            </div>
                        </div>

                        {{-- VOLATILITAS CLASS --}}
                        <div class="mb-4 rounded-2xl p-4 border-l-4 ${volColorClass}">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-bold">${data.volatility_class.name}</p>
                                    <p class="text-sm">${data.volatility_class.description}</p>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs">ATR: ${data.atr}</span>
                                    <p class="text-sm font-semibold">${data.volatility_class.trend === 'bullish' ? '🟢 Cenderung BULLISH' : (data.volatility_class.trend === 'bearish' ? '🔻 Cenderung BEARISH' : '⚖️ NETRAL')}</p>
                                </div>
                            </div>
                        </div>

                        {{-- REKOMENDASI --}}
                        <div class="mb-4 rounded-2xl p-4 ${data.recommendation.color === 'emerald' ? 'bg-emerald-50 border-l-4 border-emerald-500' : 'bg-red-50 border-l-4 border-red-500'}">
                            <p class="font-bold">📌 Rekomendasi</p>
                            <p class="text-sm mt-1">${data.recommendation.directional}</p>
                            <p class="text-sm font-semibold mt-1">Target: ${data.recommendation.target}</p>
                            <p class="text-sm mt-1">${data.recommendation.advice}</p>
                        </div>

                        {{-- TARGET HARGA --}}
                        <h4 class="font-bold text-gray-700 mb-2">🎯 Target Harga</h4>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 mb-6">
                            ${targetCards}
                        </div>

                        {{-- DEMAND ZONE --}}
                        <h4 class="font-bold text-emerald-700 mb-2">🟢 Demand Zone (Area Support / Beli)</h4>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 mb-6">
                            ${demandZonesHtml}
                        </div>

                        {{-- SUPPLY ZONE --}}
                        <h4 class="font-bold text-red-700 mb-2">🔻 Supply Zone (Area Resistance / Jual)</h4>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 mb-6">
                            ${supplyZonesHtml}
                        </div>

                        {{-- ANALISIS --}}
                        <div class="rounded-2xl bg-gray-50 p-5">
                            <p class="text-sm font-semibold text-gray-700">📊 Analisis Lengkap</p>
                            <div class="mt-3 space-y-2 text-sm">
                                <div class="rounded-xl bg-white p-3">${escapeHtml(data.analysis.volatility)}</div>
                                <div class="rounded-xl bg-white p-3">${escapeHtml(data.analysis.volatility_trend)}</div>
                                <div class="rounded-xl bg-white p-3">${escapeHtml(data.analysis.position)}</div>
                                <div class="rounded-xl bg-white p-3">${escapeHtml(data.analysis.potential)}</div>
                                <div class="rounded-xl bg-white p-3">${escapeHtml(data.analysis.distance_to_ba)} | ${escapeHtml(data.analysis.distance_to_bb)}</div>
                                <div class="rounded-xl bg-amber-50 p-3 text-amber-800">💡 ${escapeHtml(data.analysis.timeframe_advice)}</div>
                                <div class="rounded-xl bg-blue-50 p-3 text-blue-800">⚠️ ${escapeHtml(data.analysis.risk_advice)}</div>
                            </div>
                        </div>

                        {{-- DETAIL INPUT --}}
                        <div class="mt-6 rounded-2xl bg-gray-50 p-5">
                            <p class="text-sm font-semibold text-gray-700">Detail Input</p>
                            <div class="mt-3 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                                <div class="rounded-xl bg-white p-2 text-center"><div class="text-gray-500">Harga</div><div class="font-bold">${data.price}</div></div>
                                <div class="rounded-xl bg-white p-2 text-center"><div class="text-gray-500">ATR</div><div class="font-bold">${data.atr}</div></div>
                                <div class="rounded-xl bg-white p-2 text-center"><div class="text-gray-500">BA</div><div class="font-bold text-red-600">${data.ba}</div></div>
                                <div class="rounded-xl bg-white p-2 text-center"><div class="text-gray-500">BT</div><div class="font-bold">${data.bt}</div></div>
                                <div class="rounded-xl bg-white p-2 text-center"><div class="text-gray-500">BB</div><div class="font-bold text-green-600">${data.bb}</div></div>
                                <div class="rounded-xl bg-white p-2 text-center"><div class="text-gray-500">Timeframe</div><div class="font-bold text-xs">${data.timeframe_label}</div></div>
                            </div>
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
                        console.error('Server mengembalikan HTML, bukan JSON:', htmlText.substring(0, 1500));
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
                        alert(result.message || 'Terjadi kesalahan saat menghitung.');
                        return;
                    }

                    if (!result.success) {
                        alert(result.message || 'Gagal menghitung.');
                        return;
                    }

                    renderResults(result.data);
                } catch (error) {
                    alert('Gagal menghubungi server. Silakan coba lagi.');
                    console.error(error);
                } finally {
                    calculateButton.disabled = false;
                    calculateButton.textContent = '📊 Hitung Volatilitas';
                    calculateButton.classList.remove('opacity-70', 'cursor-not-allowed');
                }
            }

            updatePositionStyle();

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
