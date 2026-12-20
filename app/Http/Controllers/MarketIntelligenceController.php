<?php

namespace App\Http\Controllers;

use App\Services\MarketIntelligenceService;
use Illuminate\View\View;

class MarketIntelligenceController extends Controller
{
    public function __invoke(MarketIntelligenceService $marketIntelligence): View
    {
        return view('market-intelligence.index', $marketIntelligence->dashboard());
    }
}
