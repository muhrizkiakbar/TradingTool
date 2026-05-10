<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-bold leading-tight text-gray-800">
                📊 Algerian Trading Tool
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Kalkulator target profit berdasarkan Teknik Algerian (DeMarker) | Scalping & Intraday
            </p>
        </div>
    </x-slot>

    @php
        $selectedMode = old('mode', $mode ?? 'scalping');
        $selectedPosition = old('position', $position ?? 'buy');
        $priceValue = old('price', $price ?? '');
        $currentZoneValue = old('current_zone', $currentZone ?? '');
        $targets = $targets ?? [];

        $hasTargets = count($targets) > 0;
        $isBuy = $selectedPosition === 'buy';

        $modeLabel = $selectedMode === 'scalping' ? 'Scalping (5 Menit)' : 'Intraday / Swing (15M/1H)';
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
                                Input Perhitungan Algerian
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Masukkan mode trading, posisi, harga sekarang, dan zona DeMarker saat ini.
                            </p>
                        </div>

                        <form id="algerian-form" method="POST" action="{{ route('trading-tool.algerian.calculate') }}" class="mt-6">
                            @csrf

                            {{-- MODE --}}
                            <div>
                                <label for="mode" class="block text-sm font-semibold text-gray-700">
                                    Mode Trading
                                </label>
                                <select id="mode" name="mode" class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Pilih Mode</option>
                                    <option value="scalping" @selected($selectedMode === 'scalping')>⚡ Scalping (TF 5 Menit)</option>
                                    <option value="intraday_swing" @selected($selectedMode === 'intraday_swing')>📅 Intraday / Swing (TF 15M/1H)</option>
                                </select>
                                <p data-error-field="mode" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                            </div>

                            {{-- POSITION --}}
                            <div class="mt-5">
                                <label class="block text-sm font-semibold text-gray-700">Posisi</label>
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
                                <label for="price" class="block text-sm font-semibold text-gray-700">Harga Sekarang</label>
                                <input id="price" type="text" name="price" inputmode="decimal" value="{{ $priceValue }}" placeholder="Contoh: 12500 atau 12500.75" class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <p class="mt-1 text-xs text-gray-500">Tanpa koma dan maksimal 2 angka desimal.</p>
                                <p data-error-field="price" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                            </div>

                            {{-- CURRENT ZONE DEMARKER --}}
                            <div class="mt-5">
                                <label for="current_zone" class="block text-sm font-semibold text-gray-700">Zona DeMarker Saat Ini</label>
                                <select id="current_zone" name="current_zone" class="mt-2 w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Pilih Zona</option>
                                    <optgroup label="🔴 ZONE BEARISH / SELL">
                                        <option value="0.94-1.00" @selected($currentZoneValue === '0.94-1.00')>0.94 - 1.00 (MAX OVERBOUGHT)</option>
                                        <option value="0.83-0.88" @selected($currentZoneValue === '0.83-0.88')>0.83 - 0.88 (OVERBOUGHT)</option>
                                        <option value="0.75-0.77" @selected($currentZoneValue === '0.75-0.77')>0.75 - 0.77 (SIDEWAYS BEARISH)</option>
                                        <option value="0.70-0.73" @selected($currentZoneValue === '0.70-0.73')>0.70 - 0.73 (OVERBOUGHT WARNING)</option>
                                    </optgroup>
                                    <optgroup label="⚠️ ZONE TRAP / PERHATIAN">
                                        <option value="0.57-0.68" @selected($currentZoneValue === '0.57-0.68')>0.57 - 0.68 (TRAP BULLISH)</option>
                                        <option value="0.50" @selected($currentZoneValue === '0.50')>0.50 (NETRAL)</option>
                                        <option value="0.30-0.43" @selected($currentZoneValue === '0.30-0.43')>0.30 - 0.43 (TRAP BEARISH)</option>
                                    </optgroup>
                                    <optgroup label="🟢 ZONE BULLISH / BUY">
                                        <option value="0.23-0.27" @selected($currentZoneValue === '0.23-0.27')>0.23 - 0.27 (SIDEWAYS BULLISH)</option>
                                        <option value="0.13-0.17" @selected($currentZoneValue === '0.13-0.17')>0.13 - 0.17 (TREND CHANGE BULLISH)</option>
                                        <option value="0.00-0.07" @selected($currentZoneValue === '0.00-0.07')>0.00 - 0.07 (OVERSOLD EXTREME)</option>
                                    </optgroup>
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Pilih zona di mana DeMarker berada saat ini.</p>
                                <p data-error-field="current_zone" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                            </div>

                            {{-- BUTTON --}}
                            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <button id="calculate-button" type="submit" class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700">
                                    🎯 Hitung Target Algerian
                                </button>
                                <a href="{{ route('trading-tool.algerian.index') }}" class="rounded-xl border border-gray-300 bg-white px-5 py-3 text-center text-sm font-bold text-gray-700 shadow-sm transition hover:bg-gray-50">
                                    🔄 Reset
                                </a>
                            </div>
                        </form>

                        {{-- ZONE REFERENCE --}}
                        <div class="mt-6 rounded-2xl bg-indigo-50 p-5 text-sm text-indigo-800 ring-1 ring-indigo-100">
                            <p class="font-semibold">📖 Referensi Cepat Zona DeMarker</p>
                            <div class="mt-2 grid grid-cols-2 gap-2 text-xs">
                                <div class="rounded bg-red-100 p-2 text-red-700"><strong>🔴 SELL:</strong> 0.70 - 1.00</div>
                                <div class="rounded bg-emerald-100 p-2 text-emerald-700"><strong>🟢 BUY:</strong> 0.00 - 0.27</div>
                                <div class="rounded bg-amber-100 p-2 text-amber-700 col-span-2"><strong>⚠️ TRAP:</strong> 0.30-0.43 | 0.57-0.68 | 0.50 (Netral)</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- RESULT --}}
                <div class="lg:col-span-2">
                    <div id="result-card" class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">
                                    Hasil Target Profit Algerian
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Target berdasarkan Teknik Algerian (30, 70, 130, 170, 230, 270, 300 pips)
                                </p>
                            </div>
                            @if ($hasTargets)
                                <div class="rounded-2xl bg-slate-50 px-4 py-3 text-sm ring-1 ring-slate-100">
                                    <div class="text-gray-500">Ringkasan</div>
                                    <div class="mt-1 font-bold text-gray-900">{{ $modeLabel }} - {{ $positionLabel }}</div>
                                </div>
                            @endif
                        </div>

                        @if ($hasTargets)
                            <div class="mt-6">
                                {{-- ZONE RECOMMENDATION --}}
                                @if(isset($zoneRecommendation))
                                <div class="mb-4 rounded-2xl p-4 text-sm border-l-4
                                    @if($zoneRecommendation['color'] == 'emerald') border-emerald-500 bg-emerald-50 text-emerald-800
                                    @elseif($zoneRecommendation['color'] == 'red') border-red-500 bg-red-50 text-red-800
                                    @elseif($zoneRecommendation['color'] == 'amber') border-amber-500 bg-amber-50 text-amber-800
                                    @else border-gray-500 bg-gray-50 text-gray-800 @endif">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="font-bold">{{ $zoneRecommendation['name'] }}</p>
                                            <p class="text-xs mt-1">{{ $zoneRecommendation['warning'] }}</p>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-xs font-bold">{{ $zoneRecommendation['strength'] }}</span>
                                            <p class="text-sm font-bold mt-1">{{ $zoneRecommendation['action'] }}</p>
                                        </div>
                                    </div>
                                </div>
                                @endif

                                {{-- TARGET CARDS --}}
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                                    @foreach ($targets as $target)
                                        <div class="rounded-2xl border border-gray-100 bg-gradient-to-br from-slate-50 to-white p-3 text-center transition hover:shadow-md">
                                            <p class="text-xs font-semibold text-gray-500">{{ $target['label'] }}</p>
                                            <p class="text-sm text-emerald-600 font-mono font-bold">{{ $target['pips'] }} pips</p>
                                            <p class="mt-1 text-lg font-black text-gray-900">{{ $target['price'] }}</p>
                                            <div class="mt-1 flex justify-center">
                                                <div class="flex h-8 w-8 items-center justify-center rounded-xl {{ $isBuy ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                                    {{ $isBuy ? '↑' : '↓' }}
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- ANALYSIS --}}
                                @if(isset($analysis))
                                <div class="mt-6 rounded-2xl bg-slate-50 p-5 ring-1 ring-slate-100">
                                    <p class="text-sm font-semibold text-gray-700">📊 Analisis Algerian</p>
                                    <div class="mt-3 space-y-2 text-sm">
                                        <div class="rounded-xl bg-white p-3">
                                            <span class="font-semibold">⏱️ Timeframe:</span> {{ $analysis['timeframe'] }}
                                        </div>
                                        <div class="rounded-xl bg-white p-3">
                                            <span class="font-semibold">🎯 Target Maksimal:</span> {{ $analysis['max_target'] }}
                                        </div>
                                        <div class="rounded-xl bg-amber-50 p-3 text-amber-800">
                                            <span class="font-semibold">💡 Strategi:</span> {{ $analysis['strategy'] }}
                                        </div>
                                        <div class="rounded-xl bg-blue-50 p-3 text-blue-800">
                                            <span class="font-semibold">⚠️ Resiko:</span> {{ $analysis['risk'] }}
                                        </div>
                                        <div class="rounded-xl bg-emerald-50 p-3 text-emerald-800">
                                            <span class="font-semibold">📝 Saran Entry:</span> {{ $analysis['entry_advice'] }}
                                        </div>
                                    </div>
                                </div>
                                @endif

                                {{-- DETAIL INPUT --}}
                                <div class="mt-6 rounded-2xl bg-gray-50 p-5 ring-1 ring-gray-100">
                                    <p class="text-sm font-semibold text-gray-700">Detail Input</p>
                                    <div class="mt-3 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                                        <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                            <div class="text-gray-500">Mode</div>
                                            <div class="mt-1 font-bold text-gray-900">{{ $modeLabel }}</div>
                                        </div>
                                        <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                            <div class="text-gray-500">Posisi</div>
                                            <div class="mt-1 font-bold text-gray-900">{{ $positionLabel }}</div>
                                        </div>
                                        <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                            <div class="text-gray-500">Harga Sekarang</div>
                                            <div class="mt-1 font-bold text-gray-900">{{ $priceValue }}</div>
                                        </div>
                                        <div class="rounded-xl bg-white p-3 ring-1 ring-gray-100">
                                            <div class="text-gray-500">Zona DeMarker</div>
                                            <div class="mt-1 font-bold text-gray-900">{{ $currentZoneValue }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="mt-6 flex min-h-[400px] items-center justify-center rounded-3xl border-2 border-dashed border-gray-200 bg-slate-50 p-8 text-center">
                                <div>
                                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-white text-2xl shadow-sm">📈</div>
                                    <h4 class="mt-4 text-lg font-bold text-gray-900">Belum ada hasil</h4>
                                    <p class="mt-2 max-w-md text-sm text-gray-500">Pilih mode, posisi, harga sekarang, zona DeMarker, lalu klik Hitung Target Algerian.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- FORMULA INFO --}}
                    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                            <h4 class="font-bold text-gray-900">🎯 Target Pips Algerian (Scalping)</h4>
                            <div class="mt-4 space-y-2 text-sm text-gray-600">
                                <p>Buy: TP = Harga + (30, 70, 130, 170, 230, 270, 300 pips)</p>
                                <p>Sell: TP = Harga - (30, 70, 130, 170, 230, 270, 300 pips)</p>
                                <p class="mt-2 text-xs text-amber-600">Target minimal 30 pips, maksimal 300 pips untuk scalping.</p>
                            </div>
                        </div>

                        <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                            <h4 class="font-bold text-gray-900">📅 Target Pips Algerian (Intraday/Swing)</h4>
                            <div class="mt-4 space-y-2 text-sm text-gray-600">
                                <p>Target sama dengan scalping (30-300 pips) tetapi bisa lebih</p>
                                <p>Jika sentimen kuat, harga bisa melebihi 300 pips</p>
                                <p class="mt-2 text-xs text-emerald-600">Fokus di TF 15 menit atau 1 jam untuk intraday/swing.</p>
                            </div>
                        </div>
                    </div>

                    {{-- CATATAN PENTING --}}
                    <div class="mt-6 rounded-3xl bg-amber-50 p-6 shadow-sm ring-1 ring-amber-200">
                        <div class="flex items-start gap-3">
                            <span class="text-2xl">📝</span>
                            <div>
                                <h3 class="font-bold text-amber-800">Catatan Penting Teknik Algerian</h3>
                                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-amber-700">
                                    <li>Pastikan tidak entry di zona <b>TRAP (0.30-0.43 & 0.57-0.68)</b> tanpa konfirmasi tambahan.</li>
                                    <li>Di zona <b>OVERSOLD (0.00-0.07)</b> tekanan BUYER sangat kuat → jangan SELL!</li>
                                    <li>Di zona <b>OVERBOUGHT (0.83-0.88)</b> tekanan SELLER sangat kuat → jangan BUY!</li>
                                    <li>Gunakan <b>Stochastic + RSI</b> untuk konfirmasi tambahan sebelum entry.</li>
                                    <li>Untuk validasi entry, pastikan Stochastic sudah <b>patah/crossover</b> di TF 5 menit.</li>
                                    <li>Jarak Stochastic yang masih lebar = momentum masih kuat, jangan entry!</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('algerian-form');
            const resultCard = document.getElementById('result-card');
            const calculateButton = document.getElementById('calculate-button');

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

            function renderResults(data) {
                const isBuy = data.position === 'buy';
                const arrow = isBuy ? '↑' : '↓';
                const zoneColor = data.zone_recommendation.color;

                let zoneClass = '';
                if (zoneColor === 'emerald') zoneClass = 'border-emerald-500 bg-emerald-50 text-emerald-800';
                else if (zoneColor === 'red') zoneClass = 'border-red-500 bg-red-50 text-red-800';
                else if (zoneColor === 'amber') zoneClass = 'border-amber-500 bg-amber-50 text-amber-800';
                else zoneClass = 'border-gray-500 bg-gray-50 text-gray-800';

                const targetCards = data.targets.map(function (target) {
                    return `
                        <div class="rounded-2xl border border-gray-100 bg-gradient-to-br from-slate-50 to-white p-3 text-center transition hover:shadow-md">
                            <p class="text-xs font-semibold text-gray-500">${escapeHtml(target.label)}</p>
                            <p class="text-sm text-emerald-600 font-mono font-bold">${escapeHtml(target.pips)} pips</p>
                            <p class="mt-1 text-lg font-black text-gray-900">${escapeHtml(target.price)}</p>
                            <div class="mt-1 flex justify-center">
                                <div class="flex h-8 w-8 items-center justify-center rounded-xl ${isBuy ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'}">
                                    ${arrow}
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');

                resultCard.innerHTML = `
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">Hasil Target Profit Algerian</h3>
                            <p class="mt-1 text-sm text-gray-500">Target berdasarkan Teknik Algerian (30-300 pips)</p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 px-4 py-3 text-sm ring-1 ring-slate-100">
                            <div class="text-gray-500">Ringkasan</div>
                            <div class="mt-1 font-bold text-gray-900">${escapeHtml(data.mode_label)} - ${escapeHtml(data.position_label)}</div>
                        </div>
                    </div>

                    <div class="mt-6">
                        <div class="mb-4 rounded-2xl p-4 text-sm border-l-4 ${zoneClass}">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-bold">${escapeHtml(data.zone_recommendation.name)}</p>
                                    <p class="text-xs mt-1">${escapeHtml(data.zone_recommendation.warning)}</p>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-bold">${escapeHtml(data.zone_recommendation.strength)}</span>
                                    <p class="text-sm font-bold mt-1">${escapeHtml(data.zone_recommendation.action)}</p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                            ${targetCards}
                        </div>

                        <div class="mt-6 rounded-2xl bg-slate-50 p-5 ring-1 ring-slate-100">
                            <p class="text-sm font-semibold text-gray-700">📊 Analisis Algerian</p>
                            <div class="mt-3 space-y-2 text-sm">
                                <div class="rounded-xl bg-white p-3"><span class="font-semibold">⏱️ Timeframe:</span> ${escapeHtml(data.analysis.timeframe)}</div>
                                <div class="rounded-xl bg-white p-3"><span class="font-semibold">🎯 Target Maksimal:</span> ${escapeHtml(data.analysis.max_target)}</div>
                                <div class="rounded-xl bg-amber-50 p-3 text-amber-800"><span class="font-semibold">💡 Strategi:</span> ${escapeHtml(data.analysis.strategy)}</div>
                                <div class="rounded-xl bg-blue-50 p-3 text-blue-800"><span class="font-semibold">⚠️ Resiko:</span> ${escapeHtml(data.analysis.risk)}</div>
                                <div class="rounded-xl bg-emerald-50 p-3 text-emerald-800"><span class="font-semibold">📝 Saran Entry:</span> ${escapeHtml(data.analysis.entry_advice)}</div>
                            </div>
                        </div>

                        <div class="mt-6 rounded-2xl bg-gray-50 p-5 ring-1 ring-gray-100">
                            <p class="text-sm font-semibold text-gray-700">Detail Input</p>
                            <div class="mt-3 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                                <div class="rounded-xl bg-white p-3"><div class="text-gray-500">Mode</div><div class="mt-1 font-bold">${escapeHtml(data.mode_label)}</div></div>
                                <div class="rounded-xl bg-white p-3"><div class="text-gray-500">Posisi</div><div class="mt-1 font-bold">${escapeHtml(data.position_label)}</div></div>
                                <div class="rounded-xl bg-white p-3"><div class="text-gray-500">Harga Sekarang</div><div class="mt-1 font-bold">${escapeHtml(data.price)}</div></div>
                                <div class="rounded-xl bg-white p-3"><div class="text-gray-500">Zona DeMarker</div><div class="mt-1 font-bold">${escapeHtml(data.current_zone)}</div></div>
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
                    calculateButton.textContent = '🎯 Hitung Target Algerian';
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
