<?php

namespace App\Services;

class MovingAveragePhaseAnalyzer
{
    public function analyze(string $trend, string $ma200Position, string $ma20Position): array
    {
        if ($trend === 'bullish') {
            return $this->analyzeBullish($ma200Position, $ma20Position);
        }

        if ($trend === 'bearish') {
            return $this->analyzeBearish($ma200Position, $ma20Position);
        }

        return $this->unknown();
    }

    private function analyzeBullish(string $ma200Position, string $ma20Position): array
    {
        if ($ma200Position === 'atas' && $ma20Position === 'atas') {
            return [
                'phase' => 'Strong Bullish',
                'badge_class' => 'bg-emerald-100 text-emerald-800',
                'border_class' => 'border-emerald-300 bg-emerald-50',
                'signal' => 'BUY kuat',
                'lot_allocation' => '> 70%',
                'action_plan' => 'Candle kuat di atas MA20 dan MA200. Sinyal beli kuat karena harga berpotensi naik tajam.',
                'target_plan' => 'Target profit 50 sampai 200 pips dari area open BUY.',
                'stoploss_plan' => 'Stoploss 50 pips di bawah area MA20 dan MA200.',
            ];
        }

        if ($ma200Position === 'atas' && $ma20Position === 'bawah') {
            return [
                'phase' => 'Medium Bullish',
                'badge_class' => 'bg-lime-100 text-lime-800',
                'border_class' => 'border-lime-300 bg-lime-50',
                'signal' => 'BUY bertahap',
                'lot_allocation' => '70% + 30%',
                'action_plan' => 'Harga berada di atas MA200 tetapi di bawah MA20. Boleh BUY bertahap saat candle reject MA200.',
                'target_plan' => 'Jika breakout MA20, boleh jual sebagian/semua posisi dari area MA200 atau tambah 30% BUY menuju resisten terdekat di atas MA20.',
                'stoploss_plan' => 'Stoploss 50 pips di bawah MA200. Setelah breakout MA20, stoploss bisa 30 pips di bawah MA200.',
            ];
        }

        if ($ma200Position === 'bawah' && $ma20Position === 'atas') {
            return [
                'phase' => 'Weak Bullish',
                'badge_class' => 'bg-amber-100 text-amber-800',
                'border_class' => 'border-amber-300 bg-amber-50',
                'signal' => 'BUY kecil / konservatif',
                'lot_allocation' => '30% atau minimal 50% jika sudah kuat di atas MA200',
                'action_plan' => 'Harga berada di atas MA20 tetapi di bawah MA200. Jangan overlot BUY di area MA20.',
                'target_plan' => 'Target terdekat ke area MA200. Jika gagal tembus MA200, close all karena harga berpotensi berbalik tajam.',
                'stoploss_plan' => 'Stoploss di level MA20 atau 50 pips di bawah MA200 jika open setelah candle kuat di atas MA200.',
            ];
        }

        return [
            'phase' => 'Bullish Belum Valid',
            'badge_class' => 'bg-slate-100 text-slate-700',
            'border_class' => 'border-slate-200 bg-slate-50',
            'signal' => 'Tunggu konfirmasi',
            'lot_allocation' => '0%',
            'action_plan' => 'Trend dipilih bullish, tetapi candle masih berada di bawah MA20 dan MA200. Kondisi bullish belum valid.',
            'target_plan' => 'Tunggu candle kembali kuat di atas MA20 atau MA200.',
            'stoploss_plan' => 'Belum disarankan entry.',
        ];
    }

    private function analyzeBearish(string $ma200Position, string $ma20Position): array
    {
        if ($ma200Position === 'bawah' && $ma20Position === 'bawah') {
            return [
                'phase' => 'Strong Bearish',
                'badge_class' => 'bg-red-100 text-red-800',
                'border_class' => 'border-red-300 bg-red-50',
                'signal' => 'SELL kuat',
                'lot_allocation' => '> 70%',
                'action_plan' => 'Candle kuat di bawah MA20 dan MA200. Sinyal jual kuat karena harga berpotensi turun tajam.',
                'target_plan' => 'Target profit 50 sampai 200 pips dari area open SELL.',
                'stoploss_plan' => 'Stoploss 50 pips di atas area MA20 dan MA200.',
            ];
        }

        if ($ma200Position === 'bawah' && $ma20Position === 'atas') {
            return [
                'phase' => 'Medium Bearish',
                'badge_class' => 'bg-orange-100 text-orange-800',
                'border_class' => 'border-orange-300 bg-orange-50',
                'signal' => 'SELL bertahap',
                'lot_allocation' => '70% + 30%',
                'action_plan' => 'Harga berada di bawah MA200 tetapi di atas MA20. Boleh SELL bertahap saat candle reject MA200.',
                'target_plan' => 'Jika breakdown MA20, boleh close sebagian/semua posisi SELL dari area MA200 atau tambah 30% SELL menuju support terdekat di bawah MA20.',
                'stoploss_plan' => 'Stoploss 50 pips di atas MA200. Setelah breakdown MA20, stoploss bisa 30 pips di atas MA200.',
            ];
        }

        if ($ma200Position === 'atas' && $ma20Position === 'bawah') {
            return [
                'phase' => 'Weak Bearish',
                'badge_class' => 'bg-amber-100 text-amber-800',
                'border_class' => 'border-amber-300 bg-amber-50',
                'signal' => 'SELL kecil / konservatif',
                'lot_allocation' => '30% atau minimal 50% jika sudah kuat di bawah MA200',
                'action_plan' => 'Harga berada di bawah MA20 tetapi di atas MA200. Jangan overlot SELL di area MA20.',
                'target_plan' => 'Target terdekat ke area MA200. Jika gagal tembus MA200, close all karena harga berpotensi berbalik tajam.',
                'stoploss_plan' => 'Stoploss di level MA20 atau 50 pips di atas MA200 jika open setelah candle kuat di bawah MA200.',
            ];
        }

        return [
            'phase' => 'Bearish Belum Valid',
            'badge_class' => 'bg-slate-100 text-slate-700',
            'border_class' => 'border-slate-200 bg-slate-50',
            'signal' => 'Tunggu konfirmasi',
            'lot_allocation' => '0%',
            'action_plan' => 'Trend dipilih bearish, tetapi candle masih berada di atas MA20 dan MA200. Kondisi bearish belum valid.',
            'target_plan' => 'Tunggu candle kembali kuat di bawah MA20 atau MA200.',
            'stoploss_plan' => 'Belum disarankan entry.',
        ];
    }

    private function unknown(): array
    {
        return [
            'phase' => 'Tidak Diketahui',
            'badge_class' => 'bg-slate-100 text-slate-700',
            'border_class' => 'border-slate-200 bg-slate-50',
            'signal' => '-',
            'lot_allocation' => '-',
            'action_plan' => 'Data trend atau posisi MA belum lengkap.',
            'target_plan' => '-',
            'stoploss_plan' => '-',
        ];
    }
}
