<?php

namespace App\Http\Controllers\TradingTool;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class VolatilityController extends Controller
{
    public function index()
    {
        return view('trading-tool.volatility.index', [
            'mode' => old('mode', 'scalping'),
            'position' => old('position', 'buy'),
            'price' => old('price', ''),
            'atr' => old('atr', ''),
            'ba' => old('ba', ''),
            'bb' => old('bb', ''),
            'bt' => old('bt', ''),
            'timeframe' => old('timeframe', '15m'),
            'results' => null,
        ]);
    }

    public function calculate(Request $request)
    {
        $request->validate([
            'mode' => 'required|in:scalping,intraday,longterm',
            'position' => 'required|in:buy,sell',
            'price' => 'required|numeric|min:0',
            'atr' => 'required|numeric|min:0',
            'ba' => 'required|numeric|min:0',
            'bb' => 'required|numeric|min:0',
            'bt' => 'required|numeric|min:0',
            'timeframe' => 'required|in:15m,1h,4h',
        ]);

        $mode = $request->mode;
        $position = $request->position;
        $price = (float) $request->price;
        $atr = (float) $request->atr;
        $ba = (float) $request->ba;
        $bb = (float) $request->bb;
        $bt = (float) $request->bt;
        $timeframe = $request->timeframe;

        // Hitung titik volatil
        $va1 = $price + $atr;
        $va2 = $price + (2 * $atr);
        $vb1 = $price - $atr;
        $vb2 = $price - (2 * $atr);

        // Klasifikasi volatilitas berdasarkan ATR
        $volatilityClass = $this->getVolatilityClass($atr);

        // Posisi candle relatif terhadap Bollinger Tengah
        $candlePosition = $price >= $bt ? 'above' : 'below';

        // Rekomendasi berdasarkan posisi candle
        $recommendation = $this->getRecommendation($candlePosition, $position, $price, $ba, $bb, $bt, $va1, $va2, $vb1, $vb2);

        // Target harga
        $targets = $this->calculateTargets($mode, $position, $price, $atr, $ba, $bb);

        // Demand & Supply Zone
        $demandZones = $this->calculateDemandZones($price, $atr, $bb, $vb1, $vb2, $timeframe);
        $supplyZones = $this->calculateSupplyZones($price, $atr, $ba, $va1, $va2, $timeframe);

        // Analisis tambahan
        $analysis = $this->getAnalysis($mode, $candlePosition, $volatilityClass, $price, $ba, $bb, $bt);

        return response()->json([
            'success' => true,
            'data' => [
                'mode' => $mode,
                'position' => $position,
                'price' => number_format($price, 2, '.', ''),
                'atr' => $atr,
                'ba' => number_format($ba, 2, '.', ''),
                'bb' => number_format($bb, 2, '.', ''),
                'bt' => number_format($bt, 2, '.', ''),
                'timeframe' => $timeframe,
                'timeframe_label' => $this->getTimeframeLabel($timeframe),
                'mode_label' => $this->getModeLabel($mode),
                'position_label' => strtoupper($position),
                'va1' => number_format($va1, 2, '.', ''),
                'va2' => number_format($va2, 2, '.', ''),
                'vb1' => number_format($vb1, 2, '.', ''),
                'vb2' => number_format($vb2, 2, '.', ''),
                'volatility_class' => $volatilityClass,
                'candle_position' => $candlePosition,
                'recommendation' => $recommendation,
                'targets' => $targets,
                'demand_zones' => $demandZones,
                'supply_zones' => $supplyZones,
                'analysis' => $analysis,
            ]
        ]);
    }

    private function getTimeframeLabel($timeframe)
    {
        $labels = [
            '15m' => '15 Menit (Jangka Pendek - Scalping)',
            '1h' => '1 Jam (Jangka Menengah - Intraday)',
            '4h' => '4 Jam (Jangka Panjang - Swing)'
        ];
        return $labels[$timeframe] ?? $timeframe;
    }

    private function getModeLabel($mode)
    {
        $labels = [
            'scalping' => 'Scalping (Target 30-70 pips)',
            'intraday' => 'Intraday (Target 70-170 pips)',
            'longterm' => 'Long Term (Target 170-300+ pips)'
        ];
        return $labels[$mode] ?? $mode;
    }

    private function getVolatilityClass($atr)
    {
        if ($atr < 5) {
            return ['class' => 'very_low', 'name' => 'Very Low Volatil', 'description' => 'Market sangat stagnan, hati-hati entry', 'color' => 'gray', 'trend' => 'netral'];
        } elseif ($atr >= 5 && $atr < 10) {
            return ['class' => 'low', 'name' => 'Low Volatil', 'description' => 'Market stagnan, tekanan buyer dan seller seimbang', 'color' => 'amber', 'trend' => 'bearish'];
        } elseif ($atr >= 10 && $atr < 15) {
            return ['class' => 'medium_low', 'name' => 'Medium Low Volatil', 'description' => 'Mulai ada pergerakan tapi masih terbatas', 'color' => 'amber', 'trend' => 'bearish'];
        } elseif ($atr >= 15 && $atr < 25) {
            return ['class' => 'strong_low', 'name' => 'Strong Low Volatil', 'description' => 'Market cenderung ke arah BEARISH', 'color' => 'orange', 'trend' => 'bearish'];
        } elseif ($atr >= 25 && $atr < 35) {
            return ['class' => 'weak_high', 'name' => 'Weak High Volatil', 'description' => 'Mulai ada gejolak, FEAR market mulai tinggi', 'color' => 'orange', 'trend' => 'bullish'];
        } elseif ($atr >= 35 && $atr < 50) {
            return ['class' => 'medium_high', 'name' => 'Medium High Volatil', 'description' => 'Pergerakan agresif, tekanan buyer meningkat', 'color' => 'red', 'trend' => 'bullish'];
        } else {
            return ['class' => 'strong_high', 'name' => 'Strong High Volatil', 'description' => 'HIGH GREEDY, market bergerak agresif ke arah BULLISH', 'color' => 'red', 'trend' => 'bullish'];
        }
    }

    private function getRecommendation($candlePosition, $position, $price, $ba, $bb, $bt, $va1, $va2, $vb1, $vb2)
    {
        $recommendation = [];

        if ($candlePosition === 'above') {
            $recommendation['directional'] = 'Candle di ATAS Bollinger Tengah → Potensi menuju Bollinger Atas';
            $recommendation['target'] = "Target terdekat: BA ($ba)";
            $recommendation['supply'] = "Area supply terdekat: $va1 - $va2";

            if ($position === 'buy') {
                $recommendation['action'] = 'BUY';
                $recommendation['advice'] = 'Candle kuat di atas BT, target ke BA. Pastikan Stochastic golden cross.';
                $recommendation['color'] = 'emerald';
            } else {
                $recommendation['action'] = 'SELL (Jika gagal breakout BA)';
                $recommendation['advice'] = 'Jika candle gagal breakout BA dan reversal, siap SELL.';
                $recommendation['color'] = 'red';
            }
        } else {
            $recommendation['directional'] = 'Candle di BAWAH Bollinger Tengah → Potensi menuju Bollinger Bawah';
            $recommendation['target'] = "Target terdekat: BB ($bb)";
            $recommendation['demand'] = "Area demand terdekat: $vb1 - $vb2";

            if ($position === 'sell') {
                $recommendation['action'] = 'SELL';
                $recommendation['advice'] = 'Candle kuat di bawah BT, target ke BB. Pastikan Stochastic death cross.';
                $recommendation['color'] = 'red';
            } else {
                $recommendation['action'] = 'BUY (Jika gagal ambruk BB)';
                $recommendation['advice'] = 'Jika candle gagal ambruk BB dan reversal, siap BUY.';
                $recommendation['color'] = 'emerald';
            }
        }

        return $recommendation;
    }

    private function calculateTargets($mode, $position, $price, $atr, $ba, $bb)
    {
        $targets = [];

        if ($mode === 'scalping') {
            $pips = [30, 70, 130];
            $descriptions = ['Target minimal', 'Target aman', 'Target lanjutan'];
        } elseif ($mode === 'intraday') {
            $pips = [70, 130, 170];
            $descriptions = ['Target minimal intraday', 'Target menengah', 'Target maksimal intraday'];
        } else {
            $pips = [170, 230, 300];
            $descriptions = ['Target minimal long term', 'Target ekspansi', 'Target tertinggi'];
        }

        foreach ($pips as $index => $pip) {
            if ($position === 'buy') {
                $targetPrice = $price + $pip;
            } else {
                $targetPrice = $price - $pip;
            }

            $targets[] = [
                'label' => 'TP' . ($index + 1),
                'pips' => $pip,
                'price' => number_format($targetPrice, 2, '.', ''),
                'description' => $descriptions[$index],
            ];
        }

        // Tambahan target berdasarkan Bollinger
        if ($position === 'buy') {
            $targets[] = [
                'label' => 'BA',
                'pips' => round(abs($ba - $price), 2),
                'price' => number_format($ba, 2, '.', ''),
                'description' => 'Bollinger Atas (level psikologis)',
            ];
        } else {
            $targets[] = [
                'label' => 'BB',
                'pips' => round(abs($price - $bb), 2),
                'price' => number_format($bb, 2, '.', ''),
                'description' => 'Bollinger Bawah (level psikologis)',
            ];
        }

        return $targets;
    }

    private function calculateDemandZones($price, $atr, $bb, $vb1, $vb2, $timeframe)
    {
        $zones = [];

        // Zona berdasarkan timeframe
        if ($timeframe === '15m') {
            $zones[] = ['level' => number_format($vb1, 2, '.', '') . ' - ' . number_format($bb, 2, '.', ''), 'timeframe' => '15m', 'description' => 'Area demand terdekat (VB1 ke BB)'];
            $zones[] = ['level' => number_format($vb2, 2, '.', '') . ' - ' . number_format($vb1, 2, '.', ''), 'timeframe' => '15m', 'description' => 'Area demand lanjutan (VB2 ke VB1)'];
        } elseif ($timeframe === '1h') {
            $zones[] = ['level' => number_format($vb1, 2, '.', '') . ' - ' . number_format($bb, 2, '.', ''), 'timeframe' => '1h', 'description' => 'Area demand terdekat (VB1 ke BB)'];
            $zones[] = ['level' => number_format($vb2, 2, '.', '') . ' - ' . number_format($vb1, 2, '.', ''), 'timeframe' => '1h', 'description' => 'Area demand lanjutan (VB2 ke VB1)'];
            $zones[] = ['level' => number_format($vb2 - 15, 2, '.', '') . ' - ' . number_format($vb2, 2, '.', ''), 'timeframe' => '1h', 'description' => 'Area demand kuat (level reversal potensial)'];
        } else {
            $zones[] = ['level' => number_format($vb1, 2, '.', '') . ' - ' . number_format($bb, 2, '.', ''), 'timeframe' => '4h', 'description' => 'Area demand terdekat (VB1 ke BB)'];
            $zones[] = ['level' => number_format($vb2, 2, '.', '') . ' - ' . number_format($vb1, 2, '.', ''), 'timeframe' => '4h', 'description' => 'Area demand lanjutan (VB2 ke VB1)'];
            $zones[] = ['level' => number_format($vb2 - 20, 2, '.', '') . ' - ' . number_format($vb2, 2, '.', ''), 'timeframe' => '4h', 'description' => 'Area demand utama (level reversal market maker)'];
        }

        return $zones;
    }

    private function calculateSupplyZones($price, $atr, $ba, $va1, $va2, $timeframe)
    {
        $zones = [];

        if ($timeframe === '15m') {
            $zones[] = ['level' => number_format($ba, 2, '.', '') . ' - ' . number_format($va1, 2, '.', ''), 'timeframe' => '15m', 'description' => 'Area supply terdekat (BA ke VA1)'];
            $zones[] = ['level' => number_format($va1, 2, '.', '') . ' - ' . number_format($va2, 2, '.', ''), 'timeframe' => '15m', 'description' => 'Area supply lanjutan (VA1 ke VA2)'];
        } elseif ($timeframe === '1h') {
            $zones[] = ['level' => number_format($ba, 2, '.', '') . ' - ' . number_format($va1, 2, '.', ''), 'timeframe' => '1h', 'description' => 'Area supply terdekat (BA ke VA1)'];
            $zones[] = ['level' => number_format($va1, 2, '.', '') . ' - ' . number_format($va2, 2, '.', ''), 'timeframe' => '1h', 'description' => 'Area supply lanjutan (VA1 ke VA2)'];
            $zones[] = ['level' => number_format($va2, 2, '.', '') . ' - ' . number_format($va2 + 15, 2, '.', ''), 'timeframe' => '1h', 'description' => 'Area supply kuat (level reversal potensial)'];
        } else {
            $zones[] = ['level' => number_format($ba, 2, '.', '') . ' - ' . number_format($va1, 2, '.', ''), 'timeframe' => '4h', 'description' => 'Area supply terdekat (BA ke VA1)'];
            $zones[] = ['level' => number_format($va1, 2, '.', '') . ' - ' . number_format($va2, 2, '.', ''), 'timeframe' => '4h', 'description' => 'Area supply lanjutan (VA1 ke VA2)'];
            $zones[] = ['level' => number_format($va2, 2, '.', '') . ' - ' . number_format($va2 + 20, 2, '.', ''), 'timeframe' => '4h', 'description' => 'Area supply utama (level reversal market maker)'];
        }

        return $zones;
    }

    private function getAnalysis($mode, $candlePosition, $volatilityClass, $price, $ba, $bb, $bt)
    {
        $analysis = [];

        // Analisis volatilitas
        $analysis['volatility'] = "Volatilitas: {$volatilityClass['name']} - {$volatilityClass['description']}";
        $analysis['volatility_trend'] = "Kecenderungan arah: " . ($volatilityClass['trend'] === 'bullish' ? '🟢 BULLISH' : ($volatilityClass['trend'] === 'bearish' ? '🔻 BEARISH' : '⚖️ NETRAL'));

        // Analisis posisi candle
        if ($candlePosition === 'above') {
            $analysis['position'] = "Posisi candle di ATAS Bollinger Tengah ($bt)";
            $analysis['potential'] = "Potensi menuju Bollinger Atas ($ba)";
            $analysis['distance_to_ba'] = "Jarak ke BA: " . round(abs($ba - $price), 2) . " poin";
            $analysis['distance_to_bb'] = "Jarak ke BB: " . round(abs($price - $bb), 2) . " poin";
        } else {
            $analysis['position'] = "Posisi candle di BAWAH Bollinger Tengah ($bt)";
            $analysis['potential'] = "Potensi menuju Bollinger Bawah ($bb)";
            $analysis['distance_to_bb'] = "Jarak ke BB: " . round(abs($price - $bb), 2) . " poin";
            $analysis['distance_to_ba'] = "Jarak ke BA: " . round(abs($ba - $price), 2) . " poin";
        }

        // Analisis mode trading
        if ($mode === 'scalping') {
            $analysis['timeframe_advice'] = 'Scalping: Fokus di TF 5-15 menit. Target 30-130 pips. Pastikan Stochastic sudah crossover.';
        } elseif ($mode === 'intraday') {
            $analysis['timeframe_advice'] = 'Intraday: Fokus di TF 1 jam. Target 70-170 pips. Konfirmasi dengan RSI dan Stochastic.';
        } else {
            $analysis['timeframe_advice'] = 'Long Term: Fokus di TF 4 jam ke atas. Target 170-300+ pips. Gunakan multi-timeframe analysis.';
        }

        // Risk management
        $analysis['risk_advice'] = 'Gunakan ATR untuk menentukan Stop Loss. SL ideal: 1-2x ATR dari harga entry.';

        return $analysis;
    }
}
