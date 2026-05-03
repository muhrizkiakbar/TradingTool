<?php

namespace App\Http\Controllers;

use App\Http\Requests\TradingTargetRequest;
use App\Services\TradingTargetCalculator;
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
    ): View {
        $validated = $request->validated();

        $targets = $calculator->calculate(
            $validated['mode'],
            $validated['position'],
            (float) $validated['price'],
            isset($validated['stddev']) ? (float) $validated['stddev'] : null
        );

        return view('trading-tool.index', [
            'targets' => $targets,
            'mode' => $validated['mode'],
            'position' => $validated['position'],
            'price' => $validated['price'],
            'stddev' => $validated['stddev'] ?? '',
        ]);
    }
}
