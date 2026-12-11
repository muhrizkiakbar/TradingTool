<x-app-layout>
    <x-slot name="header">
        <div><h1>Workspace trading</h1><p class="mt-2 text-sm text-slate-500">Pilih alat yang Anda butuhkan untuk menyiapkan entry berikutnya.</p></div>
    </x-slot>
    <div class="workspace-page space-y-6">
        <section class="workspace-panel flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
            <div class="flex items-start gap-3"><span class="section-icon"><x-icon name="journal" /></span><div><h2 class="workspace-panel-title">Trading Journal</h2><p class="workspace-panel-subtitle">Catat setup dan tinjau rencana trading Anda.</p></div></div>
            <a href="{{ route('trading-journals.index') }}" class="ui-button ui-button--primary shrink-0">Buka jurnal <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </section>
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Kalkulator trading">
            @foreach ([['trading-tool.stddev.index', 'sigma', 'StdDev + Stochastic', 'Hitung target dari deviasi harga.'], ['trading-tool.algerian.index', 'target', 'Algerian', 'Target dan referensi zona DeMarker.'], ['trading-tool.volatility.index', 'activity', 'Volatility', 'Analisis ATR dan Bollinger Bands.'], ['trading-tool.expected-move.index', 'calculator', 'Market Maker Level', 'Estimasi rentang dari implied volatility.']] as [$route, $icon, $label, $description])
                <a href="{{ route($route) }}" class="workspace-panel block transition-colors hover:border-teal-400"><span class="section-icon"><x-icon :name="$icon" /></span><h2 class="mt-4 text-base font-bold text-slate-900">{{ $label }}</h2><p class="mt-2 text-sm leading-relaxed text-slate-500">{{ $description }}</p></a>
            @endforeach
        </section>
    </div>
</x-app-layout>
