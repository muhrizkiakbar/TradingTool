<?php

namespace App\Http\Controllers\TradingTool;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AlgerianController extends Controller
{
    public function index()
    {
        return view('trading-tool.algerian.index', [
            'mode' => old('mode', 'scalping'),
            'position' => old('position', 'buy'),
            'price' => old('price', ''),
            'currentZone' => old('current_zone', ''),
            'targets' => [],
        ]);
    }

    public function calculate(Request $request)
    {
        $request->validate([
            'mode' => 'required|in:scalping,intraday_swing',
            'position' => 'required|in:buy,sell',
            'price' => 'required|numeric|min:0',
            'current_zone' => 'required|string',
        ]);

        $mode = $request->mode;
        $position = $request->position;
        $price = (float) $request->price;
        $currentZone = $request->current_zone;

        // Target pips berdasarkan teknik Algerian
        $pipsTargets = [
            'TP1' => 30,
            'TP2' => 70,
            'TP3' => 130,
            'TP4' => 170,
            'TP5' => 230,
            'TP6' => 270,
            'TP7' => 300,
        ];

        // Rekomendasi berdasarkan zona
        $zoneRecommendation = $this->getZoneRecommendation($currentZone, $position);

        // Hitung target harga
        $targets = [];
        foreach ($pipsTargets as $label => $pips) {
            if ($position === 'buy') {
                $targetPrice = $price + $pips;
            } else {
                $targetPrice = $price - $pips;
            }

            // Format dengan 2 desimal
            $targetPrice = number_format($targetPrice, 2, '.', '');

            $targets[] = [
                'label' => $label,
                'pips' => $pips,
                'price' => $targetPrice,
            ];
        }

        // Analisis berdasarkan mode
        $analysis = $this->getAnalysis($mode, $position, $currentZone, $price);

        return response()->json([
            'success' => true,
            'data' => [
                'mode' => $mode,
                'position' => $position,
                'price' => $request->price,
                'current_zone' => $currentZone,
                'mode_label' => $mode === 'scalping' ? 'Scalping (5 Menit)' : 'Intraday / Swing (15M/1H)',
                'position_label' => strtoupper($position),
                'targets' => $targets,
                'zone_recommendation' => $zoneRecommendation,
                'analysis' => $analysis,
            ]
        ]);
    }

    private function getZoneRecommendation($zone, $position)
    {
        $zones = [
            '0.00-0.07' => [
                'name' => 'OVERSOLD EXTREME',
                'action' => 'BUY FULL LOT',
                'warning' => 'Jangan SEKALI-KALI masuk SELL!',
                'color' => 'emerald',
                'strength' => '🔥🔥🔥 SANGAT KUAT'
            ],
            '0.13-0.17' => [
                'name' => 'TREND CHANGE BULLISH',
                'action' => 'BUY (jangan agresif)',
                'warning' => 'Market maker mulai beli perlahan',
                'color' => 'emerald',
                'strength' => '🔥🔥 AGAK KUAT'
            ],
            '0.23-0.27' => [
                'name' => 'SIDEWAYS BULLISH',
                'action' => 'BUY jika mantul',
                'warning' => 'Jika rejection, bearish lanjutan',
                'color' => 'emerald',
                'strength' => '🔥🔥 MEDIUM'
            ],
            '0.30-0.43' => [
                'name' => 'TRAP BEARISH',
                'action' => 'PERHATIKAN POSISI CANDLE',
                'warning' => 'Candle bisa uji MA20/MA200',
                'color' => 'amber',
                'strength' => '⚠️ PERHATIAN'
            ],
            '0.50' => [
                'name' => 'NETRAL',
                'action' => 'PERHATIKAN PERUBAHAN TREND',
                'warning' => 'Titik netral, tunggu konfirmasi',
                'color' => 'gray',
                'strength' => '⚖️ NETRAL'
            ],
            '0.57-0.68' => [
                'name' => 'TRAP BULLISH',
                'action' => 'FOKUS KE GARIS MA',
                'warning' => 'Perhatikan MA yang akan diuji',
                'color' => 'amber',
                'strength' => '⚠️ PERHATIAN'
            ],
            '0.70-0.73' => [
                'name' => 'OVERBOUGHT WARNING',
                'action' => 'SIAP SELL (perlahan)',
                'warning' => 'Market maker mulai buang posisi BUY',
                'color' => 'red',
                'strength' => '🔥🔥🔥 SANGAT KUAT'
            ],
            '0.75-0.77' => [
                'name' => 'SIDEWAYS BEARISH',
                'action' => 'SELL jika gagal mantul',
                'warning' => 'Jika mantul sukses, sideways untuk BUY',
                'color' => 'red',
                'strength' => '🔥🔥🔥 SANGAT KUAT'
            ],
            '0.83-0.88' => [
                'name' => 'OVERBOUGHT',
                'action' => 'SIAP SELL',
                'warning' => 'Area jenuh beli',
                'color' => 'red',
                'strength' => '🔥🔥🔥 SANGAT KUAT'
            ],
            '0.94-1.00' => [
                'name' => 'MAX OVERBOUGHT',
                'action' => 'SELL',
                'warning' => 'Level maksimum jenuh beli',
                'color' => 'red',
                'strength' => '🔥🔥🔥🔥 EKSTREM'
            ],
        ];

        $default = [
            'name' => 'Zona Tidak Dikenal',
            'action' => 'KONFIRMASI DENGAN RSI/STOCHASTIC',
            'warning' => 'Pastikan zona DeMarker valid',
            'color' => 'gray',
            'strength' => '❓ PERIKSA ULANG'
        ];

        $recommendation = $zones[$zone] ?? $default;

        // Jika posisi SELL tapi zona bullish, beri peringatan
        if ($position === 'sell' && in_array($recommendation['color'], ['emerald'])) {
            $recommendation['warning'] .= ' ⚠️ PERINGATAN: Anda memilih SELL tapi DeMarker di zona BULLISH!';
            $recommendation['color'] = 'red';
        }

        // Jika posisi BUY tapi zona bearish, beri peringatan
        if ($position === 'buy' && in_array($recommendation['color'], ['red'])) {
            $recommendation['warning'] .= ' ⚠️ PERINGATAN: Anda memilih BUY tapi DeMarker di zona BEARISH!';
            $recommendation['color'] = 'emerald';
        }

        return $recommendation;
    }

    private function getAnalysis($mode, $position, $zone, $price)
    {
        $analysis = [];

        // Target maksimal berdasarkan mode
        if ($mode === 'scalping') {
            $analysis['max_target'] = '300 pips (TP7)';
            $analysis['timeframe'] = 'TF 5 MENIT';
            $analysis['note'] = 'Scalping: Fokus di timeframe 5 menit. Target minimal 30 pips.';
        } else {
            $analysis['max_target'] = '300+ pips (bisa lebih)';
            $analysis['timeframe'] = 'TF 15 MENIT / 1 JAM';
            $analysis['note'] = 'Intraday/Swing: Fokus di timeframe 15 menit atau 1 jam. Target bisa melebihi 300 pips jika sentimen kuat.';
        }

        // Zona spesifik
        $zoneNumber = (float) str_replace(['-', '>', '<'], '', explode('-', $zone)[0]);

        if ($zoneNumber <= 0.07) {
            $analysis['strategy'] = '🔥 Zona OVERSOLD EXTREME - Tekanan BUYER akan mendominasi sangat kuat. Boleh full lot untuk BUY.';
            $analysis['risk'] = 'RENDAH (karena sudah oversold extreme)';
        } elseif ($zoneNumber >= 0.83) {
            $analysis['strategy'] = '🔥 Zona OVERBOUGHT - Tekanan SELLER akan mendominasi. Siapkan posisi SELL.';
            $analysis['risk'] = 'RENDAH (karena sudah overbought)';
        } elseif ($zoneNumber >= 0.3 && $zoneNumber <= 0.43) {
            $analysis['strategy'] = '⚠️ Zona TRAP BEARISH - Perhatikan posisi candle saat memasuki zona ini. Candle bisa menguji MA20/MA200.';
            $analysis['risk'] = 'TINGGI (zona trap, tunggu konfirmasi)';
        } elseif ($zoneNumber >= 0.57 && $zoneNumber <= 0.68) {
            $analysis['strategy'] = '⚠️ Zona TRAP BULLISH - Perhatikan candle saat memasuki zona ini. Fokus kepada garis MA yang akan diuji.';
            $analysis['risk'] = 'TINGGI (zona trap, tunggu konfirmasi)';
        } else {
            $analysis['strategy'] = '📊 Zona normal - Tunggu konfirmasi dari Stochastic dan RSI sebelum entry.';
            $analysis['risk'] = 'SEDANG (perlu konfirmasi tambahan)';
        }

        // Analisis tambahan berdasarkan posisi
        if ($position === 'buy') {
            $analysis['entry_advice'] = 'Pastikan Stochastic sudah golden cross di LTF (5 menit) dan RSI tidak di zona 42-62.';
        } else {
            $analysis['entry_advice'] = 'Pastikan Stochastic sudah death cross di LTF (5 menit) dan RSI tidak di zona 42-62.';
        }

        return $analysis;
    }
}
