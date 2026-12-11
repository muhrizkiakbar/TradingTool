<?php

use App\Http\Controllers\CheatSheetController;
use App\Http\Controllers\TradingTool\StdDevController;
use App\Http\Controllers\TradingTool\AlgerianController;
use App\Http\Controllers\TradingTool\VolatilityController;
use App\Http\Controllers\TradingTool\ExpectedMoveController;
use App\Http\Controllers\TradingJournalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', function () {
        return redirect()->route('trading-journals.index');
    })->name('dashboard');


    Route::get('/trading-tool/stddev', [StdDevController::class, 'stddev'])
        ->name('trading-tool.stddev.index');

    Route::post('/trading-tool/stddev_calculate', [StdDevController::class, 'stddev_calculate'])
        ->name('trading-tool.stddev.calculate');


    Route::get('/trading-tool/algerian', [AlgerianController::class, 'index'])->name('trading-tool.algerian.index');
    Route::post('/trading-tool/algerian/calculate', [AlgerianController::class, 'calculate'])->name('trading-tool.algerian.calculate');

    Route::get('/trading-tool/volatility', [VolatilityController::class, 'index'])->name('trading-tool.volatility.index');
    Route::post('/trading-tool/volatility/calculate', [VolatilityController::class, 'calculate'])->name('trading-tool.volatility.calculate');

    Route::get('/trading-tool/expected-move', [ExpectedMoveController::class, 'index'])->name('trading-tool.expected-move.index');


    Route::get('/trading-journals', [TradingJournalController::class, 'index'])
    ->name('trading-journals.index');

    Route::post('/trading-journals', [TradingJournalController::class, 'store'])
        ->name('trading-journals.store');

    Route::delete('/trading-journals/{tradingJournal}', [TradingJournalController::class, 'destroy'])
        ->name('trading-journals.destroy');

    Route::get('/cheatsheet/rsi', [CheatSheetController::class, 'rsi_stoch'])->name('cheatsheet.rsi.index');
    Route::get('/cheatsheet/algerian', [CheatSheetController::class, 'algerian'])->name('cheatsheet.algerian.index');
    Route::get('/cheatsheet/volatility', [CheatSheetController::class, 'volatility'])->name('cheatsheet.volatility.index');

});

require __DIR__ . '/auth.php';
