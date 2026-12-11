<x-guest-layout>
    <x-auth-heading title="Periksa email Anda." description="Buka email yang kami kirim, lalu klik tautan verifikasi untuk melanjutkan." />
    @if (session('status') == 'verification-link-sent')
        <p role="status" class="form-status mb-5">Tautan verifikasi baru sudah dikirim. Periksa kotak masuk atau folder spam Anda.</p>
    @endif
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-relaxed text-slate-600"><x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-teal-700" /><p>Belum menerima emailnya? Anda bisa meminta tautan baru lewat tombol di bawah.</p></div>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <x-primary-button class="w-full">Kirim ulang email verifikasi</x-primary-button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="auth-link min-h-11 px-3">Keluar dari akun</button>
    </form>
</x-guest-layout>
