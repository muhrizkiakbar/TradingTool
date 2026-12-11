<?php

namespace App\Http\Controllers\TradingTool;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ExpectedMoveController extends Controller
{
    public function index(): View
    {
        return view('trading-tool.expected-move.index');
    }
}
