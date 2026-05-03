<?php

use App\Http\Controllers\TradingToolController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('trading-tool.index');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', function () {
        return redirect()->route('trading-tool.index');
    })->name('dashboard');

    Route::get('/trading-tool', [TradingToolController::class, 'index'])
        ->name('trading-tool.index');

    Route::post('/trading-tool/calculate', [TradingToolController::class, 'calculate'])
        ->name('trading-tool.calculate');
});

require __DIR__ . '/auth.php';
