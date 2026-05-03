<?php

namespace App\Http\Controllers;

use App\Http\Requests\TradingTargetRequest;
use App\Services\TradingTargetCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class TradingToolController extends Controller
{
    public function index(): View
    {
        return view('trading-tool.index', [
            'targets' => [],
            'mode' => 'scalping',
            'position' => 'buy',
            'price' => '',
            'stddev' => '',
        ]);
    }

    public function calculate(
        TradingTargetRequest $request,
        TradingTargetCalculator $calculator
    ): JsonResponse {
        $validated = $request->validated();

        $targets = $calculator->calculate(
            $validated['mode'],
            $validated['position'],
            (float) $validated['price'],
            isset($validated['stddev']) && $validated['stddev'] !== ''
                ? (float) $validated['stddev']
                : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Target berhasil dihitung.',
            'data' => [
                'targets' => $targets,
                'mode' => $validated['mode'],
                'mode_label' => $validated['mode'] === 'scalping'
                    ? 'Scalping'
                    : 'Intraday / Swing',
                'position' => $validated['position'],
                'position_label' => strtoupper($validated['position']),
                'price' => $validated['price'],
                'stddev' => $validated['stddev'] ?? '',
            ],
        ]);
    }
}
