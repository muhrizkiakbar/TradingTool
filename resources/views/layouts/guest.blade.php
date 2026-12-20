<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0f172a">
        <title>Akun · Trading Tool</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="auth-body font-sans antialiased">
        <a href="#auth-content" class="skip-link">Langsung ke formulir</a>
        <div class="auth-shell">
            <aside class="auth-story" aria-label="Tentang Trading Tool">
                <a href="{{ url('/') }}" class="workspace-brand"><span class="workspace-brand-mark"><x-icon name="chart" class="h-6 w-6" /></span><span class="text-lg font-bold tracking-tight text-white">Trading Tool</span></a>
                <div class="auth-story-copy">
                    <p class="mb-5 text-xs font-semibold uppercase tracking-widest text-teal-300">Workspace trading pribadi</p>
                    <h2>Siapkan rencana<br>sebelum entry.</h2>
                    <p>Satu workspace untuk menghitung target, merencanakan risiko, dan meninjau setiap setup trading Anda.</p>
                    <div class="mt-10">
                        <div class="auth-feature"><x-icon name="calculator" class="mt-0.5 h-5 w-5 text-teal-300" /><div><p class="text-sm font-semibold text-slate-100">Kalkulator dalam satu tempat</p><p class="mt-1 text-sm text-slate-400">Hitung target dan area level sesuai rencana trading Anda.</p></div></div>
                        <div class="auth-feature"><x-icon name="journal" class="mt-0.5 h-5 w-5 text-teal-300" /><div><p class="text-sm font-semibold text-slate-100">Catat, lalu evaluasi</p><p class="mt-1 text-sm text-slate-400">Simpan setup dan rencana risiko dalam jurnal pribadi.</p></div></div>
                        <div class="auth-feature"><x-icon name="book" class="mt-0.5 h-5 w-5 text-teal-300" /><div><p class="text-sm font-semibold text-slate-100">Referensi saat dibutuhkan</p><p class="mt-1 text-sm text-slate-400">Cheatsheet indikator dan strategi yang mudah ditemukan.</p></div></div>
                    </div>
                </div>
                <p class="text-xs text-slate-400">Simpan catatan Anda untuk evaluasi berikutnya.</p>
            </aside>
            <main id="auth-content" class="auth-main" tabindex="-1">
                <a href="{{ url('/') }}" class="mb-8 flex items-center gap-3 text-lg font-bold text-slate-900 lg:hidden"><span class="section-icon"><x-icon name="chart" /></span>Trading Tool</a>
                <div class="auth-card">{{ $slot }}</div>
                <p class="auth-note">Trading melibatkan risiko. Gunakan perhitungan sebagai referensi, bukan jaminan keuntungan.</p>
            </main>
        </div>
    </body>
</html>
