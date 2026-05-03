<?php

use App\Http\Controllers\TradingToolController;
use App\Http\Controllers\TradingJournalController;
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


    Route::get('/trading-journals', [TradingJournalController::class, 'index'])
    ->name('trading-journals.index');

    Route::post('/trading-journals', [TradingJournalController::class, 'store'])
        ->name('trading-journals.store');

    Route::delete('/trading-journals/{tradingJournal}', [TradingJournalController::class, 'destroy'])
        ->name('trading-journals.destroy');
});

require __DIR__ . '/auth.php';
