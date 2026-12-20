@php
    $pageTitle = match (true) {
        request()->routeIs('dashboard') => 'Dashboard',
        request()->routeIs('trading-tool.stddev.*') => 'StdDev + Stochastic',
        request()->routeIs('trading-tool.algerian.*') => 'Algerian',
        request()->routeIs('trading-tool.volatility.*') => 'Volatility',
        request()->routeIs('trading-tool.expected-move.*') => 'Market Maker Level',
        request()->routeIs('market-intelligence.*') => 'Market Intelligence',
        request()->routeIs('cheatsheet.rsi.*') => 'RSI + Stochastic',
        request()->routeIs('cheatsheet.algerian.*') => 'Teknik Algerian',
        request()->routeIs('cheatsheet.volatility.*') => 'Ilmu Volatilitas',
        request()->routeIs('profile.*') => 'Profil Akun',
        default => 'Trading Journal',
    };
    $pageCategory = request()->routeIs('cheatsheet.*') ? 'Referensi strategi' : (request()->routeIs('trading-tool.*') ? 'Kalkulator trading' : (request()->routeIs('market-intelligence.*') ? 'Konteks pasar' : (request()->routeIs('dashboard') ? 'Ringkasan workspace' : 'Ruang kerja pribadi')));
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0f172a">
        <title>{{ $pageTitle }} · Trading Tool</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="workspace-body font-sans antialiased">
        <a href="#main-content" class="skip-link">Langsung ke konten</a>
        <div x-data="workspaceShell" @keydown.escape.window="navigationOpen && closeNavigation()" class="workspace-shell">
            @include('layouts.navigation')
            <div x-cloak x-show="navigationOpen && !desktop" @click="closeNavigation()" class="workspace-backdrop" aria-hidden="true"></div>
            <div class="workspace-main" :inert="navigationOpen && !desktop">
                <div class="workspace-topbar">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" x-ref="navigationToggle" @click="openNavigation()" :aria-expanded="navigationOpen" aria-controls="workspace-navigation" aria-label="Buka navigasi" class="ui-icon-button lg:hidden"><x-icon name="menu" /></button>
                        <nav aria-label="Breadcrumb" class="workspace-breadcrumb"><span>Workspace</span><x-icon name="chevron-right" class="h-3 w-3" /><span class="truncate font-semibold text-slate-700" aria-current="page">{{ $pageTitle }}</span></nav>
                    </div>
                    <span class="workspace-context"><x-icon name="shield" class="h-4 w-4" /><span>Rencana sebelum entry</span></span>
                </div>

                @isset($header)
                    <header class="workspace-page-heading">
                        <p class="workspace-eyebrow">{{ $pageCategory }}</p>
                        {{ $header }}
                    </header>
                @endisset

                <main id="main-content" tabindex="-1" class="workspace-content">{{ $slot }}</main>
                <footer class="workspace-footer"><span>Trading Tool · Ruang kerja pribadi</span><span>Kalkulasi adalah referensi, bukan jaminan hasil.</span></footer>
            </div>
        </div>
    </body>
</html>
