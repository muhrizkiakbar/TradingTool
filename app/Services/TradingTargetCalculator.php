<?php

namespace App\Services;

class TradingTargetCalculator
{
    public function calculate(string $mode, string $position, float $price, ?float $stddev = null): array
    {
        if ($mode === 'scalping') {
            return $this->calculateScalping($position, $price, $stddev);
        }

        return $this->calculateIntradaySwing($position, $price);
    }

    private function calculateScalping(string $position, float $price, ?float $stddev): array
    {
        if ($stddev === null || $stddev <= 0) {
            return [];
        }

        $targets = [];

        for ($i = 1; $i <= 6; $i++) {
            if ($position === 'buy') {
                $targetPrice = $price + ($stddev * $i);
            } else {
                $targetPrice = $price - ($stddev * $i);
            }

            $targets[] = [
                'label' => 'TP' . $i,
                'price' => $this->formatPrice($targetPrice),
            ];
        }

        return $targets;
    }

    private function calculateIntradaySwing(string $position, float $price): array
    {
        $points = [68, 95, 144, 480];

        $targets = [];

        foreach ($points as $index => $point) {
            if ($position === 'buy') {
                $targetPrice = $price + $point;
            } else {
                $targetPrice = $price - $point;
            }

            $targets[] = [
                'label' => 'TP' . ($index + 1),
                'price' => $this->formatPrice($targetPrice),
            ];
        }

        return $targets;
    }

    private function formatPrice(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
