<?php

namespace App\Services;

class ExpectedMoveCalculator
{
    /**
     * Descriptions indexed by grid step (-16..16) to match resources/js/expected-move.js.
     */
    private const LEVEL_DESCRIPTIONS = [
        16 => 'Upper Extreme (+2σ) — Batas Ekspansi Maksimal',
        15 => 'Zona Exhaustion Ekstrem Atas / Sweep −2σ',
        14 => 'Kuartal Akhir Ekstensi Atas (+1.75σ)',
        13 => 'Sub-Grid Ekstensi Volatilitas Tinggi',
        12 => 'Mid-Extension Atas (+1.5σ) — Target Berita Besar',
        11 => 'Sub-Grid Ekstensi Lanjutan Atas',
        10 => 'Kuartal Awal Ekstensi Atas (+1.25σ)',
        9 => 'Batas Awal Ekstensi di Luar +1σ',
        8 => 'Key Resistance Utama (+1σ) — Batas Atas Wajar',
        7 => 'Zona Reversal Ekstrem Atas / Sweep Area',
        6 => 'Kuartal Atas — Zona Reaksi & Konfluensi VAH',
        5 => 'Zona Reaksi Atas / Batas Konsolidasi',
        4 => 'Mid-Upper (+0.5σ) — Titik Tengah Area Premium',
        3 => 'Area Transisi Sesi Asia–London',
        2 => 'Kuartal Awal Atas / Target TP1 Scalping',
        1 => 'Batas Awal Ekspansi Naik',
        0 => 'Equilibrium (Anchor / Daily Open) — Magnet Harga',
        -1 => 'Batas Awal Ekspansi Turun',
        -2 => 'Kuartal Awal Bawah / Target TP1 Scalping',
        -3 => 'Area Transisi Bawah',
        -4 => 'Mid-Lower (−0.5σ) — Titik Tengah Area Discount',
        -5 => 'Zona Reaksi Bawah / Area Liquidity Sweep',
        -6 => 'Kuartal Bawah — Zona Reaksi & Konfluensi VAL',
        -7 => 'Zona Reversal Ekstrem Bawah',
        -8 => 'Key Support Utama (−1σ) — Batas Bawah Wajar',
        -9 => 'Batas Awal Ekstensi di Bawah −1σ',
        -10 => 'Kuartal Awal Ekstensi Bawah (−1.25σ)',
        -11 => 'Sub-Grid Ekstensi Lanjutan Bawah',
        -12 => 'Mid-Extension Bawah (−1.5σ) — Target Berita Besar',
        -13 => 'Sub-Grid Ekstensi Volatilitas Tinggi',
        -14 => 'Kuartal Akhir Ekstensi Bawah (−1.75σ)',
        -15 => 'Zona Exhaustion Ekstrem Bawah',
        -16 => 'Lower Extreme (−2σ) — Batas Ekspansi Bawah',
    ];

    public function calculate(float $spot, float $ivPercent, int $days): array
    {
        $timeFactor = sqrt($days / 365);
        $expectedMove = $spot * ($ivPercent / 100) * $timeFactor;

        return [
            'expected_move' => $expectedMove,
            'interval' => $expectedMove * 0.125,
            'time_factor' => $timeFactor,
            'upper1' => $spot + $expectedMove,
            'lower1' => $spot - $expectedMove,
            'upper2' => $spot + (2 * $expectedMove),
            'lower2' => $spot - (2 * $expectedMove),
        ];
    }

    public function regimeKey(float $ivPercent): string
    {
        if ($ivPercent < 14) {
            return 'low';
        }

        if ($ivPercent <= 19) {
            return 'normal';
        }

        return 'high';
    }

    public function buildGrid(float $spot, float $ivPercent, int $days, bool $showExtremes = true): array
    {
        $summary = $this->calculate($spot, $ivPercent, $days);
        $limit = $showExtremes ? 16 : 8;
        $levels = [];

        for ($step = $limit; $step >= -$limit; $step--) {
            $absoluteStep = abs($step);
            $multiplier = $step / 8;
            $pct = $step * 12.5;
            $sign = $step > 0 ? '+' : '';
            $price = $spot + ($multiplier * $summary['expected_move']);

            $tier = match (true) {
                $step === 0 => 'anchor',
                $absoluteStep > 8 => 'extreme',
                in_array($absoluteStep, [4, 8], true) => 'major',
                in_array($absoluteStep, [5, 6], true) => 'reaction',
                default => 'minor',
            };

            $levels[] = [
                'sort_order' => $limit - $step,
                'pct' => $pct,
                'label' => sprintf('%s%.1f%%', $sign, $pct),
                'sigma' => sprintf('%s%.3fσ', $sign, $multiplier),
                'tier' => $tier,
                'price' => $price,
                'default_description' => self::LEVEL_DESCRIPTIONS[$step],
            ];
        }

        return $levels;
    }
}
