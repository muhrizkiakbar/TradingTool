<?php

namespace App\Http\Controllers;

use App\Http\Requests\TradingJournalRequest;
use App\Models\TradingJournal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TradingJournalController extends Controller
{
    public function index(): View
    {
        $journals = TradingJournal::query()
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('trading-journals.index', [
            'journals' => $journals,
        ]);
    }

    public function store(TradingJournalRequest $request): RedirectResponse
    {
        TradingJournal::create([
            ...$request->validated(),
            'user_id' => Auth::id(),
        ]);

        return redirect()
            ->route('trading-journals.index')
            ->with('success', 'Trading journal berhasil disimpan.');
    }

    public function destroy(TradingJournal $tradingJournal): RedirectResponse
    {
        abort_if($tradingJournal->user_id !== Auth::id(), 403);

        $tradingJournal->delete();

        return redirect()
            ->route('trading-journals.index')
            ->with('success', 'Trading journal berhasil dihapus.');
    }
}
