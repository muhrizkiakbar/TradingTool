<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-bold leading-tight text-gray-800">
                📋 Cheatsheet RSI + Stochastic Multi-Timeframe
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Bottom-Up Analysis (LTF → MTF → HTF) | RSI 14 + Stochastic 5,3,3 + Jarak Stochastic
            </p>
        </div>
    </x-slot>

    <div class="min-h-screen bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            {{-- LEVEL KUNCI --}}
            <div class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <h3 class="text-lg font-bold text-gray-900">🎯 Level Kunci RSI</h3>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                    @foreach($levels as $level)
                    <div class="rounded-xl border-l-4 bg-slate-50 p-3" style="border-left-color:
                        @if($level['value'] >= 70) #ff5577
                        @elseif($level['value'] >= 62) #88ccff
                        @elseif($level['value'] == 50) #ffffff
                        @elseif($level['value'] >= 42) #ffaa88
                        @else #88ffaa
                        @endif">
                        <div class="text-2xl font-black">{{ $level['value'] }}</div>
                        <div class="text-xs font-semibold text-gray-700">{{ $level['name'] }}</div>
                        @if($level['bullish'])
                        <div class="mt-1 text-xs text-emerald-600">🟢 {{ $level['bullish'] }}</div>
                        @endif
                        @if($level['bearish'])
                        <div class="mt-1 text-xs text-red-600">🔻 {{ $level['bearish'] }}</div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- JARAK STOCHASTIC --}}
            <div class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <h3 class="text-lg font-bold text-gray-900">📊 Jarak Stochastic (%K ke %D)</h3>
                <p class="mt-1 text-sm text-gray-500">Indikator kekuatan momentum</p>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full rounded-xl border border-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Jarak</th>
                                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Kondisi</th>
                                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Kekuatan</th>
                                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($jarakData as $item)
                            <tr class="border-t border-gray-200">
                                <td class="px-4 py-3 text-sm font-medium">{{ $item['jarak'] }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $item['kondisi'] }}</td>
                                <td class="px-4 py-3 text-sm">{{ $item['kekuatan'] }}</td>
                                <td class="px-4 py-3 text-sm {{ str_contains($item['tindakan'], 'Jangan') ? 'text-red-600' : (str_contains($item['tindakan'], '✅') ? 'text-emerald-600' : 'text-amber-600') }}">{{ $item['tindakan'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- KEKUATAN BERDASARKAN POSISI + JARAK --}}
            <div class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <h3 class="text-lg font-bold text-gray-900">📈 Kekuatan Stochastic (Posisi + Jarak)</h3>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full rounded-xl border border-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Posisi Stoch</th>
                                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Jarak</th>
                                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Kekuatan</th>
                                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Tindakan Terbaik</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($kekuatanData as $item)
                            <tr class="border-t border-gray-200 {{ $item['posisi'] == 'Overbought (&gt;70)' ? 'bg-red-50' : '' }}">
                                <td class="px-4 py-3 text-sm font-medium">{{ $item['posisi'] }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $item['jarak'] }}</td>
                                <td class="px-4 py-3 text-sm">{{ $item['kekuatan'] }}</td>
                                <td class="px-4 py-3 text-sm
                                    @if($item['type'] == 'bullish') text-emerald-600 font-semibold
                                    @elseif($item['type'] == 'bearish') text-red-600 font-semibold
                                    @else text-amber-600 @endif">
                                    {{ $item['tindakan'] }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- SKENARIO BULLISH --}}
            <div class="mb-6 rounded-3xl border-l-4 border-emerald-500 bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <div class="flex items-center gap-2">
                    <span class="text-2xl">🟢</span>
                    <h3 class="text-lg font-bold text-gray-900">12 Skenario Bullish (BUY)</h3>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full rounded-xl border border-gray-200 text-sm">
                        <thead class="bg-emerald-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">#</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Skenario</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">HTF RSI</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">MTF RSI</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">LTF RSI</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Kondisi Stoch</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Kesimpulan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bullishScenarios as $scenario)
                            <tr class="border-t border-gray-200">
                                <td class="px-3 py-2 font-bold text-emerald-600">{{ $scenario['id'] }}</td>
                                <td class="px-3 py-2 font-medium">{{ $scenario['name'] }}</td>
                                <td class="px-3 py-2 text-blue-600">{{ $scenario['htf'] }}</td>
                                <td class="px-3 py-2 text-amber-600">{{ $scenario['mtf'] }}</td>
                                <td class="px-3 py-2 text-emerald-600">{{ $scenario['ltf'] }}</td>
                                <td class="px-3 py-2 text-gray-600 text-xs">
                                    HTF: {{ $scenario['htf_stoch'] }}<br>
                                    MTF: {{ $scenario['mtf_stoch'] }}<br>
                                    LTF: {{ $scenario['ltf_stoch'] }}
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                        {{ $scenario['conclusion'] }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- SKENARIO BEARISH --}}
            <div class="mb-6 rounded-3xl border-l-4 border-red-500 bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <div class="flex items-center gap-2">
                    <span class="text-2xl">🔻</span>
                    <h3 class="text-lg font-bold text-gray-900">12 Skenario Bearish (SELL)</h3>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full rounded-xl border border-gray-200 text-sm">
                        <thead class="bg-red-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">#</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Skenario</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">HTF RSI</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">MTF RSI</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">LTF RSI</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Kondisi Stoch</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Kesimpulan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bearishScenarios as $scenario)
                            <tr class="border-t border-gray-200">
                                <td class="px-3 py-2 font-bold text-red-600">{{ $scenario['id'] }}</td>
                                <td class="px-3 py-2 font-medium">{{ $scenario['name'] }}</td>
                                <td class="px-3 py-2 text-blue-600">{{ $scenario['htf'] }}</td>
                                <td class="px-3 py-2 text-amber-600">{{ $scenario['mtf'] }}</td>
                                <td class="px-3 py-2 text-red-600">{{ $scenario['ltf'] }}</td>
                                <td class="px-3 py-2 text-gray-600 text-xs">
                                    HTF: {{ $scenario['htf_stoch'] }}<br>
                                    MTF: {{ $scenario['mtf_stoch'] }}<br>
                                    LTF: {{ $scenario['ltf_stoch'] }}
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                        {{ $scenario['conclusion'] }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ATURAN 9 DETIK --}}
            <div class="mb-6 rounded-3xl bg-gradient-to-r from-slate-800 to-slate-900 p-6 text-white shadow-sm">
                <h3 class="text-lg font-bold">🎯 ATURAN 9 DETIK (WAJIB HAFAL)</h3>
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
            <div class="rounded-3xl bg-amber-50 p-6 shadow-sm ring-1 ring-amber-200">
                <div class="flex items-start gap-3">
                    <span class="text-2xl">📝</span>
                    <div>
                        <h3 class="font-bold text-amber-800">Catatan Penting</h3>
                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-amber-700">
                            <li>Pastikan tidak entry di antara <b>RSI 42-62</b> (zona bingung/no man's land).</li>
                            <li>Tunggu Stochastic <b>patah/crossover</b> lalu entry.</li>
                            <li>Pada <b>Timeframe 15 Menit (MTF)</b> tunggu Stochastic patah dan RSI tidak berada di 42-62.</li>
                            <li>Pada <b>Timeframe 15 Menit (MTF)</b> pastikan <b>RSI PATAH</b>. Kemudian cek di TF 5 menit (LTF), jika Stochastic dan RSI juga patah maka entry.</li>
                            <li><b>Jarak Stochastic</b> yang masih lebar = momentum masih kuat, jangan entry!</li>
                            <li><b>HTF adalah RAJA</b> – jangan pernah entry jika HTF kontradiksi.</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- PRINT BUTTON --}}
            <div class="mt-6 flex justify-center">
                <button onclick="window.print()" class="rounded-xl bg-indigo-600 px-8 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700">
                    🖨️ Cetak Cheatsheet (PDF)
                </button>
            </div>
        </div>
    </div>

    <style>
        @media print {
            .sm\:hidden, .hidden, button, .bg-indigo-600, .print\:hidden {
                display: none !important;
            }
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            .bg-slate-50 {
                background: white;
            }
            .shadow-sm, .ring-1 {
                box-shadow: none;
                ring: none;
            }
            .rounded-3xl, .rounded-xl {
                border-radius: 8px;
            }
            table {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</x-app-layout>
