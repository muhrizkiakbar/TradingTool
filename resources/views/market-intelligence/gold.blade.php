<section aria-labelledby="gold-market-title" class="workspace-panel-flush">
    <h2 id="gold-market-title" class="border-b border-slate-200 px-5 py-3 text-xl font-bold tracking-tight">Acuan emas</h2>
    <div class="grid divide-y divide-slate-200 sm:grid-cols-2 sm:divide-x sm:divide-y-0">
        <article class="min-w-0 px-5 py-4">
            <h3 class="font-bold">GVZ <span class="text-sm font-medium text-slate-600">· Volatilitas emas</span></h3>
            @if ($quote = $gold['gvz']['quote'])
                <p class="mt-1 font-mono text-2xl font-semibold tabular-nums">{{ number_format($quote['value'], 2, ',', '.') }}%</p>
                <p class="text-sm text-slate-600">Penutupan <time datetime="{{ $quote['as_of']->toDateString() }}">{{ $quote['as_of']->locale('id')->translatedFormat('j M Y') }}</time></p>
                @if ($gold['gvz']['stale'])<p class="text-xs font-semibold text-amber-800">Data tersimpan · pembaruan gagal</p>@endif
            @else
                <p class="my-2 font-medium text-slate-600">GVZ belum tersedia</p>
            @endif
            <p class="mt-2 text-xs leading-5 text-slate-600"><a class="font-semibold text-teal-800 underline" href="https://www.cboe.com/tradable_products/vix/vix_historical_data/" target="_blank" rel="noopener noreferrer">Cboe</a> · Volatilitas tersirat 30 hari dari opsi GLD, dinyatakan per tahun.</p>
        </article>
        <article class="min-w-0 px-5 py-4">
            <h3 class="font-bold">Daily open XAU/USD</h3>
            @if ($quote = $gold['open']['quote'])
                @php($openedAt = $quote['as_of']->setTimezone($timezone)->locale('id'))
                <p class="mt-1 font-mono text-2xl font-semibold tabular-nums">{{ number_format($quote['value'], 3, ',', '.') }} <span class="font-sans text-sm text-slate-600">USD/oz</span></p>
                <p class="text-sm text-slate-600">Awal candle <time datetime="{{ $openedAt->toIso8601String() }}">{{ $openedAt->translatedFormat('j M Y · H:i T') }}</time></p>
                @if ($gold['open']['stale'])<p class="text-xs font-semibold text-amber-800">Data tersimpan · pembaruan gagal</p>@endif
            @else
                <p class="my-2 font-medium text-slate-600">Daily open belum tersedia</p>
            @endif
            <p class="mt-2 text-xs leading-5 text-slate-600"><a class="font-semibold text-teal-800 underline" href="https://www.tradingview.com/chart/?symbol=OANDA%3AXAUUSD" target="_blank" rel="noopener noreferrer">OANDA via TradingView</a> · Harga buka sesi harian terakhir; bisa berbeda dari broker Anda.</p>
        </article>
    </div>
</section>
