<?php

use App\Http\Controllers\CheatSheetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpectedMovePotentialAreaController;
use App\Http\Controllers\TradingTool\StdDevController;
use App\Http\Controllers\TradingTool\AlgerianController;
use App\Http\Controllers\TradingTool\VolatilityController;
use App\Http\Controllers\TradingTool\ExpectedMoveController;
use App\Http\Controllers\TradingTool\ExpectedMoveSnapshotController;
use App\Http\Controllers\TradingJournalController;
use App\Http\Controllers\MarketIntelligenceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/snapshots', [DashboardController::class, 'snapshots'])->name('dashboard.snapshots');
    Route::get('/dashboard/compare', [DashboardController::class, 'compare'])->name('dashboard.compare');
    Route::post('/dashboard/potential-areas', [ExpectedMovePotentialAreaController::class, 'store'])->name('dashboard.potential-areas.store');
    Route::patch('/dashboard/potential-areas/{potentialArea}', [ExpectedMovePotentialAreaController::class, 'update'])->name('dashboard.potential-areas.update');
    Route::delete('/dashboard/potential-areas/{potentialArea}', [ExpectedMovePotentialAreaController::class, 'destroy'])->name('dashboard.potential-areas.destroy');


    Route::get('/trading-tool/stddev', [StdDevController::class, 'stddev'])
        ->name('trading-tool.stddev.index');

    Route::post('/trading-tool/stddev_calculate', [StdDevController::class, 'stddev_calculate'])
        ->name('trading-tool.stddev.calculate');


    Route::get('/trading-tool/algerian', [AlgerianController::class, 'index'])->name('trading-tool.algerian.index');
    Route::post('/trading-tool/algerian/calculate', [AlgerianController::class, 'calculate'])->name('trading-tool.algerian.calculate');

    Route::get('/trading-tool/volatility', [VolatilityController::class, 'index'])->name('trading-tool.volatility.index');
    Route::post('/trading-tool/volatility/calculate', [VolatilityController::class, 'calculate'])->name('trading-tool.volatility.calculate');

    Route::get('/trading-tool/expected-move', [ExpectedMoveController::class, 'index'])->name('trading-tool.expected-move.index');
    Route::get('/trading-tool/expected-move/gold-history', [ExpectedMoveController::class, 'goldHistory'])->name('trading-tool.expected-move.gold-history');
    Route::post('/trading-tool/expected-move/gvz-import', [ExpectedMoveController::class, 'importGvz'])->name('trading-tool.expected-move.gvz-import');
    Route::get('/trading-tool/expected-move/snapshots', [ExpectedMoveSnapshotController::class, 'index'])->name('trading-tool.expected-move.snapshots.index');
    Route::post('/trading-tool/expected-move/snapshots', [ExpectedMoveSnapshotController::class, 'store'])->name('trading-tool.expected-move.snapshots.store');
    Route::get('/trading-tool/expected-move/snapshots/{snapshot}', [ExpectedMoveSnapshotController::class, 'show'])->name('trading-tool.expected-move.snapshots.show');
    Route::patch('/trading-tool/expected-move/snapshots/{snapshot}', [ExpectedMoveSnapshotController::class, 'update'])->name('trading-tool.expected-move.snapshots.update');
    Route::delete('/trading-tool/expected-move/snapshots/{snapshot}', [ExpectedMoveSnapshotController::class, 'destroy'])->name('trading-tool.expected-move.snapshots.destroy');
    Route::patch('/trading-tool/expected-move/snapshots/{snapshot}/levels/{level}', [ExpectedMoveSnapshotController::class, 'updateLevel'])->name('trading-tool.expected-move.snapshots.levels.update');


    Route::get('/trading-journals', [TradingJournalController::class, 'index'])
        ->name('trading-journals.index');

    Route::get('/market-intelligence', MarketIntelligenceController::class)
        ->name('market-intelligence.index');

    Route::post('/trading-journals', [TradingJournalController::class, 'store'])
        ->name('trading-journals.store');

    Route::get('/trading-journals/{tradingJournal}', [TradingJournalController::class, 'show'])
        ->name('trading-journals.show');

    Route::patch('/trading-journals/{tradingJournal}', [TradingJournalController::class, 'update'])
        ->name('trading-journals.update');

    Route::patch('/trading-journals/{tradingJournal}/close', [TradingJournalController::class, 'close'])
        ->name('trading-journals.close');

    Route::delete('/trading-journals/{tradingJournal}', [TradingJournalController::class, 'destroy'])
        ->name('trading-journals.destroy');

    Route::get('/cheatsheet/rsi', [CheatSheetController::class, 'rsi_stoch'])->name('cheatsheet.rsi.index');
    Route::get('/cheatsheet/algerian', [CheatSheetController::class, 'algerian'])->name('cheatsheet.algerian.index');
    Route::get('/cheatsheet/volatility', [CheatSheetController::class, 'volatility'])->name('cheatsheet.volatility.index');

});

require __DIR__ . '/auth.php';
