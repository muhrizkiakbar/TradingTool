<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold leading-tight text-gray-800">
                Ilmu Volatilitas
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Bollinger Bands + ATR | Analisis Demand/Supply Zone Multi-Timeframe | XAUUSD
            </p>
        </div>
    </x-slot>

    <div class="workspace-page cheatsheet-page">
        <div class="workspace-container">

            <nav class="section-navigation" aria-label="Bagian cheatsheet volatilitas">
                <span class="section-navigation-label">Bagian:</span>
                <a href="#volatility-atr">Klasifikasi ATR</a><a href="#volatility-formulas">Rumus</a><a href="#volatility-timeframes">Timeframe</a><a href="#volatility-demand">Demand</a><a href="#volatility-supply">Supply</a><a href="#volatility-rules">Aturan</a>
                <button type="button" onclick="window.print()" class="ui-button ui-button--secondary sm:ml-auto"><x-icon name="print" class="h-4 w-4" />Cetak PDF</button>
            </nav>
            {{-- PENJELASAN SINGKAT VOLATILITAS --}}
            <div class="reference-intro">
                <div class="flex items-start gap-4">
                    <span class="section-icon"><x-icon name="activity" /></span>
                    <div>
                        <h2 class="text-xl font-bold">Apa Itu Volatilitas?</h2>
                        <p class="mt-2 text-indigo-100">
                            Volatilitas adalah tingkat besarnya atau kecepatan perubahan harga dalam jangka waktu tertentu,
                            baik ke arah naik maupun turun. Ini mencerminkan seberapa fluktuatif pasar dan seberapa besar
                            risiko serta peluang yang ada.
                        </p>
                        <p class="mt-3 text-indigo-100">
                            <strong>Market Maker:</strong> Pihak (bank, lembaga keuangan) yang selalu siap membeli dan menjual
                            pada harga yang mereka tetapkan, memastikan pasar tetap likuid.
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="rounded-full bg-indigo-500 px-3 py-1 text-xs">ATR = Average True Range</span>
                            <span class="rounded-full bg-indigo-500 px-3 py-1 text-xs">Bollinger Bands</span>
                            <span class="rounded-full bg-indigo-500 px-3 py-1 text-xs">Demand/Supply Zone</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KLASIFIKASI VOLATILITAS ATR --}}
            <div id="volatility-atr" class="mb-6 workspace-panel">
                <h2 class="text-lg font-bold text-gray-900">📊 Klasifikasi Volatilitas Berdasarkan ATR</h2>
                <p class="mt-1 text-sm text-gray-500">ATR di TF 1 Jam sebagai patokan untuk melihat pergerakan market jangka menengah</p>

                <div class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
                    {{-- LOW VOLATIL --}}
                    <div class="rounded-xl border-l-4 border-amber-500 bg-amber-50 p-4">
                        <h3 class="font-bold text-amber-800">📉 LOW VOLATIL (ATR &lt; 30)</h3>
                        <p class="mt-1 text-sm text-amber-700">Market stagnan, tekanan buyer dan seller seimbang → cenderung BEARISH</p>
                        <div class="mt-3 space-y-2">
                            @foreach($atrClassifications['low']['levels'] as $level)
                            <div class="rounded-lg bg-white p-2 text-sm">
                                <span class="font-semibold">{{ $level['range'] }}</span> - {{ $level['name'] }}
                                <p class="text-xs text-gray-500">{{ $level['description'] }}</p>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- HIGH VOLATIL --}}
                    <div class="rounded-xl border-l-4 border-red-500 bg-red-50 p-4">
                        <h3 class="font-bold text-red-800">📈 HIGH VOLATIL (ATR &gt; 30)</h3>
                        <p class="mt-1 text-sm text-red-700">FEAR market tinggi, trader agresif menjadi HIGH GREEDY → cenderung BULLISH</p>
                        <div class="mt-3 space-y-2">
                            @foreach($atrClassifications['high']['levels'] as $level)
                            <div class="rounded-lg bg-white p-2 text-sm">
                                <span class="font-semibold">{{ $level['range'] }}</span> - {{ $level['name'] }}
                                <p class="text-xs text-gray-500">{{ $level['description'] }}</p>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- RUMUS VOLATILITAS --}}
            <div id="volatility-formulas" class="mb-6 workspace-panel">
                <h2 class="text-lg font-bold text-gray-900">🧮 Rumus Menghitung Tingkat Volatilitas</h2>
                <p class="mt-1 text-sm text-gray-500">Harga Close: <strong class="text-indigo-600">{{ $closePrice }}</strong></p>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($formulas as $formula)
                    <div class="rounded-xl bg-slate-50 p-4 text-center">
                        <div class="text-sm font-semibold text-gray-700">{{ $formula['name'] }}</div>
                        <div class="mt-1 font-mono text-xs text-gray-500">{{ $formula['formula'] }}</div>
                        <div class="mt-2 text-lg font-black text-indigo-600">{{ $formula['example'] }}</div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- MULTI-TIMEFRAME VOLATILITAS --}}
            <div id="volatility-timeframes" class="mb-6 workspace-panel">
                <h2 class="text-lg font-bold text-gray-900">⏱️ Analisis Multi-Timeframe Volatilitas</h2>
                <p class="mt-1 text-sm text-gray-500">Berdasarkan data XAUUSD (Harga Close: {{ $closePrice }})</p>

                <div class="mt-4 overflow-x-auto" tabindex="0">
                    <table class="min-w-full rounded-xl border border-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">Timeframe</th>
                                <th class="px-3 py-2 text-left font-semibold">Bollinger Atas</th>
                                <th class="px-3 py-2 text-left font-semibold">Bollinger Tengah</th>
                                <th class="px-3 py-2 text-left font-semibold">Bollinger Bawah</th>
                                <th class="px-3 py-2 text-left font-semibold">ATR</th>
                                <th class="px-3 py-2 text-left font-semibold">VA1 / VA2</th>
                                <th class="px-3 py-2 text-left font-semibold">VB1 / VB2</th>
                                <th class="px-3 py-2 text-left font-semibold">Posisi Candle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($timeframes as $key => $tf)
                            <tr class="border-t border-gray-200">
                                <td class="px-3 py-2 font-semibold">{{ $tf['name'] }}</td>
                                <td class="px-3 py-2 text-red-600 font-mono">{{ $tf['ba'] }}</td>
                                <td class="px-3 py-2 text-gray-600 font-mono">{{ $tf['bt'] }}</td>
                                <td class="px-3 py-2 text-green-600 font-mono">{{ $tf['bb'] }}</td>
                                <td class="px-3 py-2 font-mono">{{ $tf['atr'] }}</td>
                                <td class="px-3 py-2 font-mono">{{ $tf['va1'] }} / {{ $tf['va2'] }}</td>
                                <td class="px-3 py-2 font-mono">{{ $tf['vb1'] }} / {{ $tf['vb2'] }}</td>
                                <td class="px-3 py-2">
                                    @if($tf['candle_position'] == 'above')
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">🟢 Di Atas BT</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-700">🔻 Di Bawah BT</span>
                                    @endif
                                </td>
                            </tr>
                            <tr class="border-t border-gray-200 bg-gray-50">
                                <td colspan="8" class="px-3 py-2 text-xs text-gray-500">{{ $tf['description'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- DEMAND ZONE (AREA BELI) --}}
            <div id="volatility-demand" class="mb-6 workspace-panel border-l-4 border-l-emerald-500">
                <div class="flex items-center gap-2">
                    <x-icon name="chart" class="h-5 w-5 shrink-0 text-emerald-700" />
                    <h2 class="text-lg font-bold text-gray-900">Area Demand Market Maker (Zona Support / Beli)</h2>
                </div>
                <p class="mt-1 text-sm text-gray-500">Berdasarkan tingkat volatilitas pasar, jangkauan 40-80 pips per zona</p>

                <div class="mt-4 overflow-x-auto" tabindex="0">
                    <table class="min-w-full rounded-xl border border-gray-200 text-sm">
                        <thead class="bg-emerald-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">Level</th>
                                <th class="px-3 py-2 text-left font-semibold">Timeframe</th>
                                <th class="px-3 py-2 text-left font-semibold">Deskripsi</th>
                                <th class="px-3 py-2 text-left font-semibold">Strategi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($demandZones as $zone)
                            <tr class="border-t border-gray-200">
                                <td class="px-3 py-2 font-mono font-bold text-emerald-700">{{ $zone['level'] }}</td>
                                <td class="px-3 py-2 text-gray-600">{{ $zone['timeframe'] }}</td>
                                <td class="px-3 py-2 text-gray-600">{{ $zone['description'] }}</td>
                                <td class="px-3 py-2">
                                    <span class="text-xs text-emerald-600">Cari reversal candle + Stochastic oversold → BUY</span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- SUPPLY ZONE (AREA JUAL) --}}
            <div id="volatility-supply" class="mb-6 workspace-panel border-l-4 border-l-red-500">
                <div class="flex items-center gap-2">
                    <x-icon name="chart" class="h-5 w-5 shrink-0 rotate-180 text-red-700" />
                    <h2 class="text-lg font-bold text-gray-900">Area Supply Market Maker (Zona Resistance / Jual)</h2>
                </div>
                <p class="mt-1 text-sm text-gray-500">Berdasarkan tingkat volatilitas pasar, jangkauan 40-80 pips per zona</p>

                <div class="mt-4 overflow-x-auto" tabindex="0">
                    <table class="min-w-full rounded-xl border border-gray-200 text-sm">
                        <thead class="bg-red-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">Level</th>
                                <th class="px-3 py-2 text-left font-semibold">Timeframe</th>
                                <th class="px-3 py-2 text-left font-semibold">Deskripsi</th>
                                <th class="px-3 py-2 text-left font-semibold">Strategi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($supplyZones as $zone)
                            <tr class="border-t border-gray-200">
                                <td class="px-3 py-2 font-mono font-bold text-red-700">{{ $zone['level'] }}</td>
                                <td class="px-3 py-2 text-gray-600">{{ $zone['timeframe'] }}</td>
                                <td class="px-3 py-2 text-gray-600">{{ $zone['description'] }}</td>
                                <td class="px-3 py-2">
                                    <span class="text-xs text-red-600">Cari reversal candle + Stochastic overbought → SELL</span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- STRATEGI TRADING BERDASARKAN BOLLINGER --}}
            <div class="mb-6 workspace-panel">
                <h2 class="text-lg font-bold text-gray-900">📈 Strategi Trading dengan Bollinger Bands</h2>

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="rounded-xl bg-emerald-50 p-4">
                        <h3 class="font-bold text-emerald-800">🟢 Strategi BUY (Long)</h3>
                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-emerald-700">
                            <li>Candle kuat di <strong>ATAS Bollinger Tengah</strong></li>
                            <li>ATAU <strong>gagal ambruk</strong> Bollinger Bawah (oversold)</li>
                            <li>Target: Bollinger Atas</li>
                            <li>Konfirmasi: Stochastic oversold + golden cross</li>
                        </ul>
                    </div>
                    <div class="rounded-xl bg-red-50 p-4">
                        <h3 class="font-bold text-red-800">🔻 Strategi SELL (Short)</h3>
                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                            <li>Candle kuat di <strong>BAWAH Bollinger Tengah</strong></li>
                            <li>ATAU <strong>gagal breakout</strong> Bollinger Atas (overbought)</li>
                            <li>Target: Bollinger Bawah</li>
                            <li>Konfirmasi: Stochastic overbought + death cross</li>
                        </ul>
                    </div>
                </div>

                <div class="mt-4 rounded-xl bg-indigo-50 p-4 text-sm text-indigo-800">
                    <strong>📌 Titik Psikologis (Netral):</strong> Bollinger Tengah adalah titik netral trend jangka pendek/menengah/panjang.
                    Target kenaikan ke Bollinger Atas jika BUY, target penurunan ke Bollinger Bawah jika SELL.
                </div>
            </div>

            {{-- CARA MEMBACA BOLLINGER BANDS --}}
            <div class="mb-6 workspace-panel">
                <h2 class="text-lg font-bold text-gray-900">📖 Cara Membaca Bollinger Bands</h2>
                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-xl bg-red-50 p-4 text-center">
                        <div class="text-2xl font-bold text-red-600">BA</div>
                        <div class="text-sm font-semibold">Bollinger Atas</div>
                        <p class="mt-1 text-xs text-red-600">Overbought (Jenuh Beli)<br>Siap SELL jika gagal breakout</p>
                    </div>
                    <div class="rounded-xl bg-gray-100 p-4 text-center">
                        <div class="text-2xl font-bold text-gray-600">BT</div>
                        <div class="text-sm font-semibold">Bollinger Tengah</div>
                        <p class="mt-1 text-xs text-gray-600">Titik Psikologis (Netral)<br>Penentu arah trend</p>
                    </div>
                    <div class="rounded-xl bg-green-50 p-4 text-center">
                        <div class="text-2xl font-bold text-green-600">BB</div>
                        <div class="text-sm font-semibold">Bollinger Bawah</div>
                        <p class="mt-1 text-xs text-green-600">Oversold (Jenuh Jual)<br>Siap BUY jika gagal ambruk</p>
                    </div>
                </div>
            </div>

            {{-- ATURAN VOLATILITAS --}}
            <div id="volatility-rules" class="reference-rules">
                <h2 class="text-lg font-bold">Aturan Penting Ilmu Volatilitas</h2>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($rules as $index => $rule)
                    <div class="rounded-xl bg-white/10 p-3">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-500 text-xs font-bold text-black">{{ $index + 1 }}</span>
                        <span class="ml-2 text-sm">{{ $rule }}</span>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- CATATAN PENTING --}}
            <div class="mb-6 rounded-3xl bg-amber-50 p-6 shadow-sm ring-1 ring-amber-200">
                <div class="flex items-start gap-3">
                    <x-icon name="info" class="h-6 w-6 shrink-0 text-amber-800" />
                    <div>
                        <h2 class="font-bold text-amber-800">Catatan Penting Ilmu Volatilitas</h2>
                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-amber-700">
                            <li>ATR tidak memprediksi arah harga, hanya besarnya pergerakan. Gunakan bersama Stochastic/RSI untuk konfirmasi.</li>
                            <li><strong>Level 4558 (demand)</strong> dan <strong>Level 4691 (supply)</strong> adalah titik REVERSAL anomali market maker.</li>
                            <li>Jangkauan area demand/supply market maker: <strong>40-80 pips</strong> per zona.</li>
                            <li>Selalu pantau indikator momentum seperti <strong>Stochastic / RSI</strong> untuk melihat pembalikan momentum.</li>
                            <li>Di TF 15 menit (scalping), target minimal 30 pips, maksimal 300 pips.</li>
                            <li>Gunakan ATR untuk menentukan <strong>Stop Loss dan Take Profit</strong> yang realistis.</li>
                            <li>Semakin tinggi ATR, semakin kecil posisi agar risiko terkontrol (money management).</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- PRINT BUTTON --}}
            <div class="reference-actions">
                <button type="button" onclick="window.print()" class="ui-button ui-button--primary"><x-icon name="print" class="h-4 w-4" />Cetak cheatsheet (PDF)</button>
                <a href="{{ route('cheatsheet.rsi.index') }}" class="ui-button ui-button--secondary"><x-icon name="book" class="h-4 w-4" />Lihat cheatsheet RSI</a>
            </div>
        </div>
    </div>


</x-app-layout>
