<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CheatSheetController extends Controller
{
    public function rsi_stoch()
    {
        // Data Level Kunci
        $levels = [
            ['value' => 80, 'name' => 'OVERBOUGHT EXTREME', 'bullish' => 'Waspada reversal', 'bearish' => 'Sell area'],
            ['value' => 70, 'name' => 'OVERBOUGHT', 'bullish' => 'Potensi koreksi', 'bearish' => 'Area sell'],
            ['value' => 62, 'name' => 'BULLISH STRONG', 'bullish' => 'Uptrend kuat', 'bearish' => ''],
            ['value' => 50, 'name' => 'GARIS TENGAH', 'bullish' => '>50 bullish', 'bearish' => '<50 bearish'],
            ['value' => 42, 'name' => 'BEARISH MODERATE', 'bullish' => '', 'bearish' => 'Downtrend'],
            ['value' => 30, 'name' => 'OVERSOLD', 'bullish' => 'Area buy', 'bearish' => 'Waspada reversal'],
            ['value' => 20, 'name' => 'OVERSOLD EXTREME', 'bullish' => 'Reversal naik', 'bearish' => 'Waspada'],
        ];

        // Data Jarak Stochastic
        $jarakData = [
            ['jarak' => '>15 poin', 'kondisi' => '%K jauh di atas/bawah %D', 'kekuatan' => '🔥🔥🔥 SANGAT KUAT', 'tindakan' => 'Jangan lawan - ikuti arah'],
            ['jarak' => '8-15 poin', 'kondisi' => 'Jarak mulai mengecil', 'kekuatan' => '🔥🔥 AGAK KUAT', 'tindakan' => 'Waspada, siap monitoring'],
            ['jarak' => '3-7 poin', 'kondisi' => 'Mulai berimpit', 'kekuatan' => '🔥 LEMAH', 'tindakan' => 'Siap untuk crossover'],
            ['jarak' => '<3 poin', 'kondisi' => '%K ≈ %D', 'kekuatan' => '🔥 SANGAT LEMAH', 'tindakan' => 'Crossover akan segera'],
            ['jarak' => 'Sudah cross', 'kondisi' => '%K memotong %D', 'kekuatan' => '🔥🔥🔥 VALID', 'tindakan' => '✅ Entry jika HTF setuju'],
        ];

        // Data Kekuatan Berdasarkan Posisi + Jarak
        $kekuatanData = [
            ['posisi' => 'Oversold (&lt;30)', 'jarak' => 'Lebar (&gt;15)', 'kekuatan' => 'Masih turun kuat', 'tindakan' => 'JANGAN BELI - tunggu jarak mengecil', 'type' => 'bearish'],
            ['posisi' => 'Oversold (&lt;30)', 'jarak' => 'Mengecil (8-15)', 'kekuatan' => 'Mulai melemah', 'tindakan' => 'Pantau, siap beli', 'type' => 'wait'],
            ['posisi' => 'Oversold (&lt;30)', 'jarak' => 'Sangat dekat (&lt;3)', 'kekuatan' => 'Siap reversal', 'tindakan' => 'SIAP ENTRY - tunggu golden cross', 'type' => 'wait'],
            ['posisi' => 'Oversold (&lt;30)', 'jarak' => 'Sudah golden cross', 'kekuatan' => 'Konfirmasi reversal', 'tindakan' => '✅ ENTRY BUY', 'type' => 'bullish'],
            ['posisi' => 'Overbought (&gt;70)', 'jarak' => 'Lebar (&gt;15)', 'kekuatan' => 'Masih naik kuat', 'tindakan' => 'JANGAN JUAL - tunggu jarak mengecil', 'type' => 'bullish'],
            ['posisi' => 'Overbought (&gt;70)', 'jarak' => 'Mengecil (8-15)', 'kekuatan' => 'Mulai melemah', 'tindakan' => 'Pantau, siap jual', 'type' => 'wait'],
            ['posisi' => 'Overbought (&gt;70)', 'jarak' => 'Sangat dekat (&lt;3)', 'kekuatan' => 'Siap reversal', 'tindakan' => 'SIAP ENTRY - tunggu death cross', 'type' => 'wait'],
            ['posisi' => 'Overbought (&gt;70)', 'jarak' => 'Sudah death cross', 'kekuatan' => 'Konfirmasi reversal', 'tindakan' => '✅ ENTRY SELL', 'type' => 'bearish'],
        ];

        // Data 12 Skenario Bullish
        $bullishScenarios = [
            ['id' => 'B1', 'name' => 'PERFEK BULLISH', 'htf' => '>62', 'mtf' => '>50', 'ltf' => '30', 'htf_stoch' => '>50', 'mtf_stoch' => '<30 + mulai naik', 'ltf_stoch' => '<20 + golden cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ BOLEH ENTRY BUY'],
            ['id' => 'B2', 'name' => 'DIVERGENSI BULLISH', 'htf' => '>50', 'mtf' => '42 (turun)', 'ltf' => '30', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '40-50', 'ltf_stoch' => '<20 + golden cross', 'jarak' => 'Mengecil', 'conclusion' => '✅ SUPER - DIVERGENSI'],
            ['id' => 'B3', 'name' => 'FAILURE SWING BULLISH', 'htf' => '>50', 'mtf' => '30→35→32', 'ltf' => '30→35', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '<20→higher low', 'ltf_stoch' => '<20 + golden cross', 'jarak' => 'Lebar→cross', 'conclusion' => '✅ SUPER - FAILURE SWING'],
            ['id' => 'B4', 'name' => 'PULLBACK BULLISH', 'htf' => '>62', 'mtf' => '50', 'ltf' => '30', 'htf_stoch' => '>70', 'mtf_stoch' => '40 (turun)', 'ltf_stoch' => '<20 + golden cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ PULLBACK BUY'],
            ['id' => 'B5', 'name' => 'REJECTION DARI OVERSOLD', 'htf' => '>50', 'mtf' => '30', 'ltf' => '28→naik', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '<20 + mulai naik', 'ltf_stoch' => '<15 + golden cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ REJECTION'],
            ['id' => 'B6', 'name' => 'MTF KONFIRMASI (WAITING)', 'htf' => '>50', 'mtf' => '35', 'ltf' => '30', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '30 (bergabung)', 'ltf_stoch' => '<20 + golden cross', 'jarak' => 'Sangat dekat', 'conclusion' => '⏳ TUNGGU - SIAP ENTRY'],
            ['id' => 'B7', 'name' => 'ALIGNMENT FULL', 'htf' => '55', 'mtf' => '52', 'ltf' => '32', 'htf_stoch' => '>50', 'mtf_stoch' => '28 + golden cross', 'ltf_stoch' => '<20 + golden cross', 'jarak' => 'Cross+jarak10', 'conclusion' => '✅ PALING AMAN'],
            ['id' => 'B8', 'name' => 'EXHAUSTION BULLISH', 'htf' => '>50', 'mtf' => '33', 'ltf' => '29', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '18 + mulai jenuh', 'ltf_stoch' => '15 + golden cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ EXHAUSTION'],
            ['id' => 'B9', 'name' => 'BREAKOUT BULLISH', 'htf' => '62 (naik)', 'mtf' => '55', 'ltf' => '32', 'htf_stoch' => '60 (naik)', 'mtf_stoch' => '45 (turun)', 'ltf_stoch' => '<20 + golden cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ BREAKOUT'],
            ['id' => 'B10', 'name' => 'MORNING STAR', 'htf' => '>50', 'mtf' => '35', 'ltf' => '30', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '22', 'ltf_stoch' => '<20 + golden cross + morning star', 'jarak' => 'Sudah cross', 'conclusion' => '✅ MORNING STAR'],
            ['id' => 'B11', 'name' => 'DOUBLE BOTTOM', 'htf' => '>50', 'mtf' => '40 (higher low)', 'ltf' => '30', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '32 (higher low)', 'ltf_stoch' => '<20 + golden cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ DOUBLE BOTTOM'],
            ['id' => 'B12', 'name' => 'GOLDEN CROSS VALID', 'htf' => '>50', 'mtf' => '>50', 'ltf' => '32', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '<30 + golden cross', 'ltf_stoch' => '22 + golden cross', 'jarak' => 'Cross+jarak8-15', 'conclusion' => '✅ GOLDEN CROSS'],
        ];

        // Data 12 Skenario Bearish
        $bearishScenarios = [
            ['id' => 'S1', 'name' => 'PERFEK BEARISH', 'htf' => '<42', 'mtf' => '<50', 'ltf' => '70', 'htf_stoch' => '<50', 'mtf_stoch' => '>70 + mulai turun', 'ltf_stoch' => '>80 + death cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ BOLEH ENTRY SELL'],
            ['id' => 'S2', 'name' => 'DIVERGENSI BEARISH', 'htf' => '<50', 'mtf' => '58 (turun)', 'ltf' => '70', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '60-70', 'ltf_stoch' => '>80 + death cross', 'jarak' => 'Mengecil', 'conclusion' => '✅ SUPER - DIVERGENSI'],
            ['id' => 'S3', 'name' => 'FAILURE SWING BEARISH', 'htf' => '<50', 'mtf' => '70→65→68', 'ltf' => '70→65', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '>80→lower high', 'ltf_stoch' => '>80 + death cross', 'jarak' => 'Lebar→cross', 'conclusion' => '✅ SUPER - FAILURE SWING'],
            ['id' => 'S4', 'name' => 'PULLBACK BEARISH', 'htf' => '<38', 'mtf' => '50', 'ltf' => '70', 'htf_stoch' => '<30', 'mtf_stoch' => '60 (naik)', 'ltf_stoch' => '>80 + death cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ PULLBACK SELL'],
            ['id' => 'S5', 'name' => 'REJECTION DARI OVERBOUGHT', 'htf' => '<50', 'mtf' => '70', 'ltf' => '72→turun', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '>80 + mulai turun', 'ltf_stoch' => '>85 + death cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ REJECTION'],
            ['id' => 'S6', 'name' => 'MTF KONFIRMASI (WAITING)', 'htf' => '<50', 'mtf' => '65', 'ltf' => '70', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '70 (bergabung)', 'ltf_stoch' => '>80 + death cross', 'jarak' => 'Sangat dekat', 'conclusion' => '⏳ TUNGGU - SIAP ENTRY'],
            ['id' => 'S7', 'name' => 'ALIGNMENT FULL', 'htf' => '45', 'mtf' => '48', 'ltf' => '68', 'htf_stoch' => '<50', 'mtf_stoch' => '72 + death cross', 'ltf_stoch' => '>80 + death cross', 'jarak' => 'Cross+jarak10', 'conclusion' => '✅ PALING AMAN'],
            ['id' => 'S8', 'name' => 'EXHAUSTION BEARISH', 'htf' => '<50', 'mtf' => '67', 'ltf' => '71', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '82 + mulai jenuh', 'ltf_stoch' => '85 + death cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ EXHAUSTION'],
            ['id' => 'S9', 'name' => 'BREAKDOWN BEARISH', 'htf' => '38 (turun)', 'mtf' => '45', 'ltf' => '68', 'htf_stoch' => '40 (turun)', 'mtf_stoch' => '55 (naik)', 'ltf_stoch' => '>80 + death cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ BREAKDOWN'],
            ['id' => 'S10', 'name' => 'EVENING STAR', 'htf' => '<50', 'mtf' => '65', 'ltf' => '70', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '78', 'ltf_stoch' => '>80 + death cross + evening star', 'jarak' => 'Sudah cross', 'conclusion' => '✅ EVENING STAR'],
            ['id' => 'S11', 'name' => 'DOUBLE TOP', 'htf' => '<50', 'mtf' => '60 (lower high)', 'ltf' => '70', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '68 (lower high)', 'ltf_stoch' => '>80 + death cross', 'jarak' => 'Sudah cross', 'conclusion' => '✅ DOUBLE TOP'],
            ['id' => 'S12', 'name' => 'DEATH CROSS VALID', 'htf' => '<50', 'mtf' => '<50', 'ltf' => '68', 'htf_stoch' => 'Berapa saja', 'mtf_stoch' => '>70 + death cross', 'ltf_stoch' => '78 + death cross', 'jarak' => 'Cross+jarak8-15', 'conclusion' => '✅ DEATH CROSS'],
        ];

        // Aturan 9 Detik
        $rules = [
            'HTF adalah RAJA → jangan pernah lawan HTF',
            'Crossover di tengah (40-60) = PALSU',
            'Crossover di ekstrem + HTF setuju + jarak membesar = VALID',
            'Tunggu MTF konfirmasi setelah LTF trigger',
            'R:R < 1:2 → LEWATI',
            'Divergensi + failure swing = SINYAL TERKUAT',
            'Jarak Stochastic = INDIKATOR KEKUATAN MOMENTUM',
            'Jangan entry sebelum crossover terjadi di MTF (kecuali failure swing)',
            'Semakin lebar jarak di area ekstrem, semakin kuat sinyal reversal setelah cross',
        ];

        return view('cheatsheets.rsi.index', compact(
            'levels', 'jarakData', 'kekuatanData',
            'bullishScenarios', 'bearishScenarios', 'rules'
        ));
    }

    public function algerian()
    {
        // Data Level Kunci DeMarker
        $levels = [
            ['value' => '0.97-1.0', 'name' => 'MAX OVERBOUGHT', 'bullish' => '', 'bearish' => 'Sell area kuat', 'color' => '#ff3333'],
            ['value' => '0.83-0.88', 'name' => 'OVERBOUGHT', 'bullish' => 'Waspada', 'bearish' => 'Siap SELL', 'color' => '#ff6644'],
            ['value' => '0.75-0.77', 'name' => 'WARNING', 'bullish' => 'Waspada', 'bearish' => 'Sideways chance', 'color' => '#ffaa44'],
            ['value' => '0.7-0.73', 'name' => 'OVERBOUGHT WARNING', 'bullish' => 'Reversal turun', 'bearish' => 'Sell perlahan', 'color' => '#ff8866'],
            ['value' => '0.63-0.68', 'name' => 'TRAP BULLISH', 'bullish' => 'Jebakan', 'bearish' => 'Perhatikan MA', 'color' => '#ffaa88'],
            ['value' => '0.57', 'name' => 'TRAP BULLISH', 'bullish' => 'Jebakan', 'bearish' => 'Fokus ke MA', 'color' => '#ffcc99'],
            ['value' => '0.5', 'name' => 'NETRAL', 'bullish' => 'Mulai berkurang', 'bearish' => 'Mulai berkurang', 'color' => '#ffffff'],
            ['value' => '0.43', 'name' => 'TRAP BEARISH', 'bullish' => 'Perhatikan MA', 'bearish' => 'Jebakan', 'color' => '#aaddff'],
            ['value' => '0.38', 'name' => 'TRAP BEARISH', 'bullish' => 'Perhatikan MA', 'bearish' => 'Jebakan', 'color' => '#88ccff'],
            ['value' => '0.3-0.33', 'name' => 'TRAP BEARISH', 'bullish' => 'Uji MA', 'bearish' => 'Jebakan', 'color' => '#66aaff'],
            ['value' => '0.23-0.27', 'name' => 'SIDEWAYS CHANCE', 'bullish' => 'Potensi bullish', 'bearish' => 'Waspada', 'color' => '#44aa88'],
            ['value' => '0.13-0.17', 'name' => 'TREND CHANGE', 'bullish' => 'Siap BUY', 'bearish' => 'Berakhir', 'color' => '#44cc66'],
            ['value' => '0.03-0.07', 'name' => 'OVERSOLD', 'bullish' => 'BUY full lot', 'bearish' => 'Jangan SELL', 'color' => '#33ff44'],
            ['value' => '0', 'name' => 'MAX OVERSOLD', 'bullish' => 'BUY kuat', 'bearish' => '', 'color' => '#11ff33'],
        ];

        // Data Target Pips (Scalping)
        $targets = [
            ['level' => 'TP1', 'pips' => 30, 'description' => 'Target minimal'],
            ['level' => 'TP2', 'pips' => 70, 'description' => 'Target aman'],
            ['level' => 'TP3', 'pips' => 130, 'description' => 'Target lanjutan'],
            ['level' => 'TP4', 'pips' => 170, 'description' => 'Target menengah'],
            ['level' => 'TP5', 'pips' => 230, 'description' => 'Target ekspansi'],
            ['level' => 'TP6', 'pips' => 270, 'description' => 'Target maksimal scalping'],
            ['level' => 'TP7/MAX', 'pips' => 300, 'description' => 'Target tertinggi'],
        ];

        // Data Skenario Algerian
        $scenarios = [
            [
                'id' => 'A1',
                'name' => 'OVERSOLD EXTREME',
                'zone' => '0.00 - 0.07',
                'condition' => 'DeMarker di bawah 0.07',
                'action' => 'BUY FULL LOT',
                'target' => '30-70 pips (scalping) / 130-170 pips (intraday)',
                'warning' => 'Jangan SEKALI-KALI masuk SELL',
                'type' => 'buy'
            ],
            [
                'id' => 'A2',
                'name' => 'TREND CHANGE BULLISH',
                'zone' => '0.13 - 0.17',
                'condition' => 'DeMarker naik ke zona 0.13-0.17',
                'action' => 'BUY (jangan agresif)',
                'target' => '30-70 pips',
                'warning' => 'Market maker mulai beli perlahan',
                'type' => 'buy'
            ],
            [
                'id' => 'A3',
                'name' => 'SIDEWAYS BULLISH POTENTIAL',
                'zone' => '0.23 - 0.27',
                'condition' => 'Candle mantul di atas zona',
                'action' => 'BUY (potensi ke 0.7+)',
                'target' => '30-300 pips',
                'warning' => 'Jika rejection di zona ini, bearish lanjutan',
                'type' => 'buy'
            ],
            [
                'id' => 'A4',
                'name' => 'TRAP BEARISH',
                'zone' => '0.30 - 0.43',
                'condition' => 'Candle memasuki zona',
                'action' => 'PERHATIKAN POSISI CANDLE',
                'target' => 'Tunggu konfirmasi',
                'warning' => 'Candle bisa uji MA20/MA200',
                'type' => 'warning'
            ],
            [
                'id' => 'A5',
                'name' => 'NETRAL ZONE',
                'zone' => '0.50',
                'condition' => 'Candle di atas/bawah 0.5',
                'action' => 'Perhatikan perubahan trend',
                'target' => 'Tunggu konfirmasi',
                'warning' => 'Di atas 0.5 = tekanan bullish berkurang<br>Di bawah 0.5 = tekanan bearish berkurang',
                'type' => 'warning'
            ],
            [
                'id' => 'A6',
                'name' => 'TRAP BULLISH',
                'zone' => '0.57 - 0.68',
                'condition' => 'Candle memasuki zona',
                'action' => 'FOKUS KE GARIS MA',
                'target' => 'Tunggu konfirmasi',
                'warning' => 'Perhatikan MA yang akan diuji',
                'type' => 'warning'
            ],
            [
                'id' => 'A7',
                'name' => 'OVERBOUGHT WARNING',
                'zone' => '0.70 - 0.73',
                'condition' => 'DeMarker di zona 0.7-0.73',
                'action' => 'SIAP SELL (perlahan)',
                'target' => '30-70 pips',
                'warning' => 'Market maker mulai buang posisi BUY',
                'type' => 'sell'
            ],
            [
                'id' => 'A8',
                'name' => 'SIDEWAYS BEARISH POTENTIAL',
                'zone' => '0.75 - 0.77',
                'condition' => 'Gagal mantul >0.75',
                'action' => 'SELL (potensi ke 0.97)',
                'target' => '30-300 pips',
                'warning' => 'Jika mantul sukses, sideways untuk BUY',
                'type' => 'sell'
            ],
            [
                'id' => 'A9',
                'name' => 'OVERBOUGHT',
                'zone' => '0.83 - 0.88',
                'condition' => 'DeMarker di zona 0.83-0.88',
                'action' => 'SIAP SELL',
                'target' => '30-70 pips',
                'warning' => 'Area jenuh beli',
                'type' => 'sell'
            ],
            [
                'id' => 'A10',
                'name' => 'MAX OVERBOUGHT',
                'zone' => '0.94 - 1.00',
                'condition' => 'DeMarker di atas 0.94',
                'action' => 'SELL',
                'target' => '30-170 pips',
                'warning' => 'Level maksimum jenuh beli',
                'type' => 'sell'
            ],
        ];

        // Aturan Penting
        $rules = [
            'DeMarker adalah indikator utama, hampir sama dengan RSI tapi lebih sensitif',
            'Zona 0.03-0.07 (oversold) adalah area BUY terkuat - jangan SELL!',
            'Zona 0.83-0.88 (overbought) adalah area SELL terkuat',
            'Jika DeMarker di bawah 0.3 dan candle turun lagi = momentum bearish masih kuat',
            'Jika DeMarker di atas 0.7 dan candle naik lagi = momentum bullish masih kuat',
            'Gunakan FRACTAL untuk deteksi pembalikan trend (opsional)',
            'Gunakan MA20 + MA200 untuk melihat arah trend (opsional)',
            'Scalping: fokus di TF 5 MENIT',
            'Trading harian: fokus di TF 15 MENIT / 1 JAM',
            'Dalam tren kuat, DeMarker bisa tetap di atas 0.7 atau di bawah 0.3 dalam waktu lama',
        ];

        return view('cheatsheets.algerian.index', compact('levels', 'targets', 'scenarios', 'rules'));
    }


    public function volatility()
    {
        // Data Timeframe Results (dari materi)
        $timeframes = [
            '15m' => [
                'name' => '15 Menit (Jangka Pendek)',
                'ba' => 4646,
                'bb' => 4603,
                'bt' => 4625,
                'atr' => 7,
                'va1' => 4620,
                'va2' => 4627,
                'vb1' => 4606,
                'vb2' => 4599,
                'candle_position' => 'above', // atau 'below'
                'description' => 'Untuk keperluan scalping, fokus pada pergerakan jangka pendek'
            ],
            '1h' => [
                'name' => '1 Jam (Jangka Menengah)',
                'ba' => 4655,
                'bb' => 4558,
                'bt' => 4607,
                'atr' => 22,
                'va1' => 4635,
                'va2' => 4657,
                'vb1' => 4591,
                'vb2' => 4569,
                'candle_position' => 'above',
                'description' => 'Untuk trading intraday, melihat pergerakan market jangka menengah'
            ],
            '4h' => [
                'name' => '4 Jam (Jangka Panjang)',
                'ba' => 4653,
                'bb' => 4527,
                'bt' => 4591,
                'atr' => 39,
                'va1' => 4652,
                'va2' => 4691,
                'vb1' => 4574,
                'vb2' => 4535,
                'candle_position' => 'above',
                'description' => 'Untuk melihat trend jangka panjang dan area demand/supply utama'
            ]
        ];

        // Data ATR Klasifikasi Volatilitas
        $atrClassifications = [
            'low' => [
                'title' => 'LOW VOLATIL',
                'levels' => [
                    ['range' => '1-5', 'name' => 'Very Weak Low Volatil', 'description' => 'Market stagnan, tekanan buyer dan seller seimbang'],
                    ['range' => '5-10', 'name' => 'Medium Low Volatil', 'description' => 'Mulai ada pergerakan tapi masih terbatas'],
                    ['range' => '15-20', 'name' => 'Strong Low Volatil', 'description' => 'Market cenderung ke arah BEARISH']
                ]
            ],
            'high' => [
                'title' => 'HIGH VOLATIL',
                'levels' => [
                    ['range' => '25-35', 'name' => 'Weak High Volatil', 'description' => 'Mulai ada gejolak, FEAR market mulai tinggi'],
                    ['range' => '40-50', 'name' => 'Medium High Volatil', 'description' => 'Pergerakan agresif, tekanan buyer meningkat'],
                    ['range' => '>50 (55-75)', 'name' => 'Strong High Volatil', 'description' => 'HIGH GREEDY, market bergerak agresif ke arah BULLISH']
                ]
            ]
        ];

        // Data Demand Zone (Area Support / Beli)
        $demandZones = [
            ['level' => '4603-4607', 'timeframe' => '15m/1h', 'description' => 'Area demand terdekat, kombinasi BB bawah 15m + VB1 15m'],
            ['level' => '4591-4599', 'timeframe' => '1h/15m', 'description' => 'Area demand lanjutan, kombinasi BT 1h + VB2 15m + VB1 1h'],
            ['level' => '4569-4574', 'timeframe' => '1h/4h', 'description' => 'Area demand menengah, kombinasi VB2 1h + VB1 4h'],
            ['level' => '4558', 'timeframe' => '1h', 'description' => 'Titik REVERSAL JENUH JUAL (anomali, batas jangkauan demand zone)'],
            ['level' => '4527-4535', 'timeframe' => '4h', 'description' => 'Area demand terjauh, kombinasi BB bawah 4h + VB2 4h']
        ];

        // Data Supply Zone (Area Resistance / Jual)
        $supplyZones = [
            ['level' => '4620-4625', 'timeframe' => '15m/1h', 'description' => 'Area supply terdekat, kombinasi VA1 15m + BT 15m + BT 1h'],
            ['level' => '4627-4635', 'timeframe' => '15m/1h', 'description' => 'Area supply lanjutan, kombinasi VA2 15m + VA1 1h'],
            ['level' => '4646-4652', 'timeframe' => '15m/4h', 'description' => 'Area supply menengah, kombinasi BA 15m + VA1 4h'],
            ['level' => '4653-4657', 'timeframe' => '1h/4h', 'description' => 'Area supply kuat, kombinasi BA 1h + BA 4h'],
            ['level' => '4691', 'timeframe' => '4h', 'description' => 'Titik REVERSAL JENUH BELI (anomali, batas jangkauan supply zone)']
        ];

        // Aturan Volatilitas
        $rules = [
            'Volatilitas = seberapa rame/ tidak pasar bergerak dalam periode waktu tertentu',
            'ATR tidak memberitahu arah tren, hanya seberapa fluktuatif harga',
            'Makin volatil market → asset bergerak liar → FEAR & GREEDY tinggi → tekanan BUYER meningkat (potensi BULLISH)',
            'Low volatil → market stagnan → tekanan buyer & seller seimbang → cenderung BEARISH',
            'Gunakan ATR untuk menentukan TP & SL yang realistis',
            'ATR tinggi = volatilitas tinggi = pergerakan besar = potensi profit/risk lebih besar',
            'ATR rendah = volatilitas rendah = market sideways = lebih hati-hati entry',
            'Kombinasikan dengan Stochastic/RSI untuk konfirmasi momentum jenuh beli/jual',
            'Jangkauan area demand/supply market maker: 40-80 pips per zona',
        ];

        // Rumus Volatilitas
        $formulas = [
            [
                'name' => 'Titik Volatil Atas 1 (VA1)',
                'formula' => 'VA1 = Harga Sekarang + ATR',
                'example' => '4613 + 7 = 4620'
            ],
            [
                'name' => 'Titik Volatil Max / High Volatil (VA2)',
                'formula' => 'VA2 = Harga Sekarang + (2 × ATR)',
                'example' => '4613 + (2 × 7) = 4627'
            ],
            [
                'name' => 'Titik Volatil Bawah 1 (VB1)',
                'formula' => 'VB1 = Harga Sekarang - ATR',
                'example' => '4613 - 7 = 4606'
            ],
            [
                'name' => 'Titik Volatil Bawah 2 / Low Volatil (VB2)',
                'formula' => 'VB2 = Harga Sekarang - (2 × ATR)',
                'example' => '4613 - (2 × 7) = 4599'
            ]
        ];

        $closePrice = 4613;

        return view('cheatsheets.volatility.index', compact(
            'timeframes', 'atrClassifications', 'demandZones', 'supplyZones',
            'rules', 'formulas', 'closePrice'
        ));
    }
}
