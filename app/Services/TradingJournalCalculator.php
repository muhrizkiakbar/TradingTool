<?php

namespace App\Services;

class TradingJournalCalculator
{
    public function symbolSpec(string $symbol): array
    {
        $normalized = strtoupper(str_replace(['/', '-', ' '], '', trim($symbol)));

        if (in_array($normalized, ['XAUUSD', 'GOLD'], true)) {
            return [
                'pip_size' => 0.1,
                'contract_size' => 100.0,
                'quote_converted' => false,
                'decimals' => 2,
                'spec_label' => 'XAU/USD · 1 pip = 0.10 · 1 lot = 100 oz',
            ];
        }

        if (in_array($normalized, ['XAGUSD', 'SILVER'], true)) {
            return [
                'pip_size' => 0.01,
                'contract_size' => 5000.0,
                'quote_converted' => false,
                'decimals' => 3,
                'spec_label' => 'XAG/USD · 1 pip = 0.01 · 1 lot = 5.000 oz',
            ];
        }

        if (strlen($normalized) === 6 && str_ends_with($normalized, 'JPY')) {
            return [
                'pip_size' => 0.01,
                'contract_size' => 100000.0,
                'quote_converted' => str_starts_with($normalized, 'USD'),
                'decimals' => 3,
                'spec_label' => 'Pair JPY · 1 pip = 0.01 · 1 lot = 100k unit',
            ];
        }

        if (strlen($normalized) === 6 && str_ends_with($normalized, 'USD')) {
            return [
                'pip_size' => 0.0001,
                'contract_size' => 100000.0,
                'quote_converted' => false,
                'decimals' => 5,
                'spec_label' => 'Major FX · 1 pip = 0.0001 · 1 lot = 100k unit',
            ];
        }

        if (strlen($normalized) === 6 && str_starts_with($normalized, 'USD')) {
            return [
                'pip_size' => 0.0001,
                'contract_size' => 100000.0,
                'quote_converted' => true,
                'decimals' => 5,
                'spec_label' => 'FX USD Base · 1 pip = 0.0001 · 1 lot = 100k unit',
            ];
        }

        return [
            'pip_size' => 1.0,
            'contract_size' => 1.0,
            'quote_converted' => false,
            'decimals' => 2,
            'spec_label' => 'Standar poin · 1 poin = $1.00 per 1 lot',
        ];
    }

    public function calculate(array $input): array
    {
        $symbol = (string) ($input['symbol'] ?? 'XAU/USD');
        $side = (string) ($input['side'] ?? 'buy');
        $status = (string) ($input['status'] ?? 'open');
        $entry = isset($input['entry_price']) && is_numeric($input['entry_price']) ? (float) $input['entry_price'] : null;
        $sl = isset($input['stop_loss']) && $input['stop_loss'] !== '' && is_numeric($input['stop_loss']) ? (float) $input['stop_loss'] : null;
        $tp = isset($input['take_profit']) && $input['take_profit'] !== '' && is_numeric($input['take_profit']) ? (float) $input['take_profit'] : null;
        $exit = isset($input['exit_price']) && $input['exit_price'] !== '' && is_numeric($input['exit_price']) ? (float) $input['exit_price'] : null;
        $lot = isset($input['lot']) && is_numeric($input['lot']) ? (float) $input['lot'] : 0.01;
        $commission = isset($input['commission']) && $input['commission'] !== '' && is_numeric($input['commission']) ? (float) $input['commission'] : 0.0;

        $spec = $this->symbolSpec($symbol);
        $direction = $side === 'sell' ? -1.0 : 1.0;

        $signedRisk = ($entry !== null && $sl !== null)
            ? ($entry - $sl) * $direction
            : null;

        $signedTarget = ($entry !== null && $tp !== null)
            ? ($tp - $entry) * $direction
            : null;

        $plannedRr = ($signedRisk !== null && $signedRisk > 0 && $signedTarget !== null && $signedTarget > 0)
            ? round($signedTarget / $signedRisk, 2)
            : null;

        if ($status !== 'closed' || $entry === null || $exit === null) {
            return [
                'planned_rr' => $plannedRr,
                'outcome' => null,
                'pips' => null,
                'realized_r' => null,
                'gross_pnl' => null,
                'net_pnl' => null,
            ];
        }

        $signedMove = ($exit - $entry) * $direction;
        $pips = round($signedMove / $spec['pip_size'], 2);

        $realizedR = ($signedRisk !== null && $signedRisk > 0)
            ? round($signedMove / $signedRisk, 2)
            : null;

        $rawGross = $signedMove * $spec['contract_size'] * $lot;
        if ($spec['quote_converted'] && $exit > 0) {
            $rawGross /= $exit;
        }

        $grossPnl = round($rawGross, 2);
        $netPnl = round($grossPnl - $commission, 2);

        $outcome = match (true) {
            $netPnl > 0 => 'win',
            $netPnl < 0 => 'loss',
            default => 'breakeven',
        };

        return [
            'planned_rr' => $plannedRr,
            'outcome' => $outcome,
            'pips' => $pips,
            'realized_r' => $realizedR,
            'gross_pnl' => $grossPnl,
            'net_pnl' => $netPnl,
        ];
    }
}
