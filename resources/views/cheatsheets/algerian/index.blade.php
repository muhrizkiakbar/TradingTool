<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-bold leading-tight text-gray-800">
                📋 Cheatsheet Teknik Algerian
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                DeMarker + FRACTAL + MA20/MA200 | Scalping & Intraday | Momentum Pembalikan Arah
            </p>
        </div>
    </x-slot>

    <div class="min-h-screen bg-slate-50 py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            {{-- PENJELASAN SINGKAT --}}
            <div class="mb-6 rounded-3xl bg-gradient-to-r from-indigo-600 to-indigo-800 p-6 text-white shadow-sm">
                <div class="flex items-start gap-4">
                    <span class="text-4xl">📈</span>
                    <div>
                        <h3 class="text-xl font-bold">Apa Itu Teknik Algerian?</h3>
                        <p class="mt-2 text-indigo-100">
                            Teknik trading yang memakai momentum pergerakan harga untuk mengetahui kondisi pembalikan arah trend
                            dan menghindari fake signal (bullish/bearish) saat harga bergerak agresif.
                        </p>
                        <p class="mt-3 text-indigo-100">
                            <strong>Indikator:</strong> DeMarker (sensitifitas lebih agresif dari RSI) + FRACTAL (opsional) + MA20/MA200 (opsional)
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="rounded-full bg-indigo-500 px-3 py-1 text-xs">⏱️ Scalping: TF 5 MENIT</span>
                            <span class="rounded-full bg-indigo-500 px-3 py-1 text-xs">📅 Intraday: TF 15 MENIT / 1 JAM</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- LEVEL KUNCI DEMARKER (ZONA) --}}
            <div class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <h3 class="text-lg font-bold text-gray-900">🎯 Level Kunci DeMarker (Zona Algerian)</h3>
                <p class="mt-1 text-sm text-gray-500">Area-area penting yang harus dipahami sebelum trading</p>

                <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                    @foreach($levels as $level)
                    <div class="rounded-xl border-l-4 bg-slate-50 p-2" style="border-left-color: {{ $level['color'] }}">
                        <div class="text-sm font-black">{{ $level['value'] }}</div>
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

            {{-- TARGET PIPS SCALPING --}}
            <div class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <h3 class="text-lg font-bold text-gray-900">🎯 Target Pips (Scalping)</h3>
                <p class="mt-1 text-sm text-gray-500">Kisaran target naik/turun untuk sekali momentum scalping</p>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                    @foreach($targets as $target)
                    <div class="rounded-xl bg-gradient-to-br from-slate-100 to-slate-50 p-3 text-center">
                        <div class="text-lg font-black text-indigo-600">{{ $target['level'] }}</div>
                        <div class="text-xl font-bold">{{ $target['pips'] }}</div>
                        <div class="text-xs text-gray-500">pips</div>
                        <div class="mt-1 text-[10px] text-gray-400">{{ $target['description'] }}</div>
                    </div>
                    @endforeach
                </div>

                <div class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
                    <strong>📌 Catatan:</strong> Harga bisa naik di atas 300 pips. Perhatikan level zona DeMarker,
                    selama harga memantul di bawah level 0.5 = momentum jenuh jual (opsi BUY masih agresif),
                    jika di atas 0.5 = akan berpatokan naik 30-300 pips kembali.
                </div>
            </div>

            {{-- SKENARIO ALGERIAN --}}
            <div class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <div class="flex items-center gap-2">
                    <span class="text-2xl">📊</span>
                    <h3 class="text-lg font-bold text-gray-900">10 Skenario Teknik Algerian</h3>
                </div>
                <p class="mt-1 text-sm text-gray-500">Berdasarkan zona DeMarker dan kondisi pasar</p>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full rounded-xl border border-gray-200 text-sm">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">#</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Skenario</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Zona</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Kondisi</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Tindakan</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Target</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">Peringatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($scenarios as $scenario)
                            <tr class="border-t border-gray-200">
                                <td class="px-3 py-2 font-bold
                                    @if($scenario['type'] == 'buy') text-emerald-600
                                    @elseif($scenario['type'] == 'sell') text-red-600
                                    @else text-amber-600 @endif">
                                    {{ $scenario['id'] }}
                                </td>
                                <td class="px-3 py-2 font-medium">{{ $scenario['name'] }}</td>
                                <td class="px-3 py-2 text-blue-600 font-mono">{{ $scenario['zone'] }}</td>
                                <td class="px-3 py-2 text-gray-600">{{ $scenario['condition'] }}</td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold
                                        @if($scenario['type'] == 'buy') bg-emerald-100 text-emerald-700
                                        @elseif($scenario['type'] == 'sell') bg-red-100 text-red-700
                                        @else bg-amber-100 text-amber-700 @endif">
                                        {{ $scenario['action'] }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-xs text-gray-600">{{ $scenario['target'] }}</td>
                                <td class="px-3 py-2 text-xs">
                                    <span class="text-amber-600">⚠️</span> {{ $scenario['warning'] }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ZONA-ZONA PENTING (DETAIL) --}}
            <div class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <h3 class="text-lg font-bold text-gray-900">📖 Detail Zona & Pengecualian</h3>

                <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                    {{-- Zona Bullish --}}
                    <div class="rounded-xl border-l-4 border-emerald-500 bg-emerald-50 p-4">
                        <h4 class="font-bold text-emerald-800">🟢 Zona BUY / Bullish</h4>
                        <ul class="mt-2 space-y-2 text-sm text-emerald-700">
                            <li><strong>0.00 - 0.07</strong> → Oversold extreme, BUY full lot, target 30-70 pips</li>
                            <li><strong>0.13 - 0.17</strong> → Trend change, BUY pelan, market maker mulai beli</li>
                            <li><strong>0.23 - 0.27</strong> → Jika mantul di atas, potensi ke 0.7+ (30-300 pips)</li>
                        </ul>
                    </div>

                    {{-- Zona Bearish --}}
                    <div class="rounded-xl border-l-4 border-red-500 bg-red-50 p-4">
                        <h4 class="font-bold text-red-800">🔻 Zona SELL / Bearish</h4>
                        <ul class="mt-2 space-y-2 text-sm text-red-700">
                            <li><strong>0.70 - 0.73</strong> → Overbought warning, SIAP SELL perlahan</li>
                            <li><strong>0.75 - 0.77</strong> → Jika gagal mantul, SELL potensi ke 0.97</li>
                            <li><strong>0.83 - 0.88</strong> → Overbought, SIAP SELL</li>
                            <li><strong>0.94 - 1.00</strong> → Max overbought, SELL target 30-170 pips</li>
                        </ul>
                    </div>

                    {{-- Zona Trap / Warning --}}
                    <div class="rounded-xl border-l-4 border-amber-500 bg-amber-50 p-4">
                        <h4 class="font-bold text-amber-800">⚠️ Zona TRAP / Peringatan</h4>
                        <ul class="mt-2 space-y-2 text-sm text-amber-700">
                            <li><strong>0.30 - 0.43</strong> → Jebakan bearish, perhatikan posisi candle dan uji MA</li>
                            <li><strong>0.57 - 0.68</strong> → Jebakan bullish, fokus ke garis MA yang akan diuji</li>
                            <li><strong>0.50</strong> → Titik netral, di atas = tekanan bullish berkurang, di bawah = tekanan bearish berkurang</li>
                        </ul>
                    </div>

                    {{-- Pengecualian --}}
                    <div class="rounded-xl border-l-4 border-purple-500 bg-purple-50 p-4">
                        <h4 class="font-bold text-purple-800">📌 Pengecualian & Catatan Khusus</h4>
                        <ul class="mt-2 space-y-2 text-sm text-purple-700">
                            <li><strong>Zona 0.23-0.27:</strong> Jika candle mantul di atas → bullish; jika rejection → bearish lanjutan</li>
                            <li><strong>Zona 0.75-0.77:</strong> Jika gagal mantul >0.75 → sideways untuk BUY hingga level 0.94-0.97</li>
                            <li><strong>Tren kuat:</strong> DeMarker bisa tetap di atas 0.7 atau di bawah 0.3 dalam waktu lama</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- ATURAN PENTING --}}
            <div class="mb-6 rounded-3xl bg-gradient-to-r from-slate-800 to-slate-900 p-6 text-white shadow-sm">
                <h3 class="text-lg font-bold">🎯 ATURAN PENTING TEKNIK ALGERIAN</h3>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($rules as $index => $rule)
                    <div class="rounded-xl bg-white/10 p-3">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-500 text-xs font-bold text-black">{{ $index + 1 }}</span>
                        <span class="ml-2 text-sm">{{ $rule }}</span>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- CARA TRADING --}}
            <div class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <h3 class="text-lg font-bold text-gray-900">📝 Cara Trading dengan Teknik Algerian</h3>
                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <div class="flex items-center gap-2">
                            <span class="text-2xl">1️⃣</span>
                            <span class="font-bold">Identifikasi Zona DeMarker</span>
                        </div>
                        <p class="mt-2 text-sm text-gray-600">
                            Lihat posisi DeMarker saat ini. Apakah di zona oversold (0.00-0.07), overbought (0.83-0.88),
                            atau zona trap (0.30-0.43 / 0.57-0.68)?
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-4">
                        <div class="flex items-center gap-2">
                            <span class="text-2xl">2️⃣</span>
                            <span class="font-bold">Konfirmasi dengan FRACTAL (Opsional)</span>
                        </div>
                        <p class="mt-2 text-sm text-gray-600">
                            Gunakan FRACTAL untuk mendeteksi pembalikan trend. Jika fractal terbentuk di zona ekstrem,
                            sinyal semakin kuat.
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-4">
                        <div class="flex items-center gap-2">
                            <span class="text-2xl">3️⃣</span>
                            <span class="font-bold">Cek MA20 & MA200 (Opsional)</span>
                        </div>
                        <p class="mt-2 text-sm text-gray-600">
                            Lihat posisi candle terhadap MA20 dan MA200. Apakah candle menguji area resisten/support?
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-4">
                        <div class="flex items-center gap-2">
                            <span class="text-2xl">4️⃣</span>
                            <span class="font-bold">Eksekusi dengan Manajemen Risiko</span>
                        </div>
                        <p class="mt-2 text-sm text-gray-600">
                            Entry sesuai zona (BUY di oversold, SELL di overbought). Target minimal 30 pips,
                            maksimal 300 pips. Jangan lupa stop loss!
                        </p>
                    </div>
                </div>

                <div class="mt-4 rounded-xl bg-indigo-50 p-4 text-sm text-indigo-800">
                    <strong>💡 Note:</strong> Teknik Algerian banyak digunakan analis big bank di ASIA (China + Rusia) dan EROPA (Swiss).
                    Nama "Algorian" memiliki makna simbol kenaikan atau skala peningkatan ke arah POSITIF.
                    Teknik ini paling efektif untuk market yang sedang UPTREND tapi cenderung koreksi sehat.
                </div>
            </div>

            {{-- PERBANDINGAN DENGAN RSI --}}
            <div class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
                <h3 class="text-lg font-bold text-gray-900">🔄 Perbandingan DeMarker vs RSI</h3>
                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                        <h4 class="font-bold text-emerald-800">📊 DeMarker (Algerian)</h4>
                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-emerald-700">
                            <li>Lebih sensitif dan agresif</li>
                            <li>Zona jenuh jual: 0.00-0.07 (ekstrem)</li>
                            <li>Zona jenuh beli: 0.83-0.88 (ekstrem)</li>
                            <li>Ada zona trap (0.30-0.43 & 0.57-0.68)</li>
                            <li>Target pips: 30, 70, 130, 170, 230, 270, 300</li>
                        </ul>
                    </div>
                    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                        <h4 class="font-bold text-blue-800">📈 RSI (Standar)</h4>
                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-blue-700">
                            <li>Lebih lambat dan stabil</li>
                            <li>Zona jenuh jual: 30 (oversold)</li>
                            <li>Zona jenuh beli: 70 (overbought)</li>
                            <li>Tidak ada zona trap spesifik</li>
                            <li>Target pips tergantung strategi</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- PRINT BUTTON --}}
            <div class="mt-6 flex justify-center gap-4">
                <button onclick="window.print()" class="rounded-xl bg-indigo-600 px-8 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700">
                    🖨️ Cetak Cheatsheet (PDF)
                </button>
                <a href="{{ route('cheatsheet.rsi.index') }}" class="rounded-xl border border-gray-300 bg-white px-8 py-3 text-sm font-bold text-gray-700 shadow-sm transition hover:bg-gray-50">
                    📊 Lihat RSI Cheatsheet
                </a>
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
            .bg-gradient-to-r {
                background: #1e293b;
            }
        }
    </style>
</x-app-layout>
