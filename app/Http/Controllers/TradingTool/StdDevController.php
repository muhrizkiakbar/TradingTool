<?php

namespace App\Http\Controllers\TradingTool;

use App\Http\Requests\StdDevTargetRequest;
use App\Services\StdDevTargetCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use App\Http\Controllers\Controller;

class StdDevController extends Controller
{
    public function stddev(): View
    {
        return view('trading-tool.stddev.index', [
            'targets' => [],
            'mode' => 'scalping',
            'position' => 'buy',
            'price' => '',
            'stddev' => '',
        ]);
    }

    public function stddev_calculate(
        StdDevTargetRequest $request,
        StdDevTargetCalculator $calculator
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
