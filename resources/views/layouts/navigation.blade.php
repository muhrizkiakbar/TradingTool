<aside id="workspace-navigation" x-ref="navigation" class="workspace-sidebar" :class="{ 'is-open': navigationOpen }" :inert="!desktop && !navigationOpen" :role="!desktop && navigationOpen ? 'dialog' : null" :aria-modal="!desktop && navigationOpen ? 'true' : null" aria-label="Navigasi Trading Tool" @keydown.tab="trapNavigationFocus($event)">
    <div class="workspace-sidebar-brand">
        <a href="{{ route('dashboard') }}" class="workspace-brand" aria-label="Trading Tool — halaman utama">
            <span class="workspace-brand-mark"><x-icon name="chart" class="h-6 w-6" /></span>
            <span><span class="block text-base font-bold tracking-tight text-white">Trading Tool</span><span class="mt-0.5 block text-xs text-slate-400">Jurnal & kalkulator</span></span>
        </a>
        <button type="button" class="workspace-sidebar-close lg:hidden" @click="closeNavigation()" aria-label="Tutup navigasi"><x-icon name="close" /></button>
    </div>

    <nav class="workspace-navigation" aria-label="Menu utama">
        <div class="workspace-nav-section">
            <p class="workspace-nav-label">Workspace</p>
            <x-workspace-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="home" label="Dashboard" />
            <x-workspace-nav-link :href="route('trading-journals.index')" :active="request()->routeIs('trading-journals.*')" icon="journal" label="Trading Journal" />
            <x-workspace-nav-link :href="route('market-intelligence.index')" :active="request()->routeIs('market-intelligence.*')" icon="globe" label="Market Intelligence" />
        </div>
        <div class="workspace-nav-section">
            <p class="workspace-nav-label">Kalkulator</p>
            <x-workspace-nav-link :href="route('trading-tool.stddev.index')" :active="request()->routeIs('trading-tool.stddev.*')" icon="sigma" label="StdDev + Stochastic" />
            <x-workspace-nav-link :href="route('trading-tool.algerian.index')" :active="request()->routeIs('trading-tool.algerian.*')" icon="target" label="Algerian" />
            <x-workspace-nav-link :href="route('trading-tool.volatility.index')" :active="request()->routeIs('trading-tool.volatility.*')" icon="activity" label="Volatility" />
            <x-workspace-nav-link :href="route('trading-tool.expected-move.index')" :active="request()->routeIs('trading-tool.expected-move.*')" icon="calculator" label="Market Maker Level" />
        </div>
        <div class="workspace-nav-section">
            <p class="workspace-nav-label">Referensi</p>
            <x-workspace-nav-link :href="route('cheatsheet.rsi.index')" :active="request()->routeIs('cheatsheet.rsi.*')" icon="book" label="RSI + Stochastic" />
            <x-workspace-nav-link :href="route('cheatsheet.algerian.index')" :active="request()->routeIs('cheatsheet.algerian.*')" icon="book" label="Teknik Algerian" />
            <x-workspace-nav-link :href="route('cheatsheet.volatility.index')" :active="request()->routeIs('cheatsheet.volatility.*')" icon="book" label="Ilmu Volatilitas" />
        </div>
    </nav>

    <div class="workspace-sidebar-bottom">
        <div class="workspace-risk-note"><x-icon name="shield" class="h-5 w-5 shrink-0 text-teal-300" /><p>Rencanakan setiap entry.<br><span class="text-slate-400">Utamakan manajemen risiko.</span></p></div>
        <div class="workspace-account">
            <span class="workspace-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
            <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-slate-100">{{ Auth::user()->name }}</p><p class="truncate text-xs text-slate-400">{{ Auth::user()->email }}</p></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="workspace-sidebar-close" aria-label="Keluar dari akun" title="Keluar dari akun"><x-icon name="logout" /></button>
            </form>
        </div>
    </div>
</aside>
