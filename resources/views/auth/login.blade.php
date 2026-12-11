<x-guest-layout>
    <x-auth-heading title="Selamat datang kembali." description="Masuk untuk melanjutkan rencana dan jurnal trading Anda." />
    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="email" value="Alamat email" />
            <x-text-input id="email" class="mt-2 block w-full" type="email" name="email" :value="old('email')" placeholder="nama@email.com" required autofocus autocomplete="username" :aria-invalid="$errors->has('email') ? 'true' : 'false'" aria-describedby="{{ $errors->has('email') ? 'email-error' : '' }}" />
            <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Password" />
            <x-password-input id="password" required :aria-invalid="$errors->has('password') ? 'true' : 'false'" aria-describedby="{{ $errors->has('password') ? 'password-error' : '' }}" />
            <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-sm text-slate-600"><input id="remember_me" type="checkbox" class="rounded border-slate-300 text-teal-700 focus:ring-teal-600" name="remember">Ingat saya</label>
            @if (Route::has('password.request'))<a class="auth-link" href="{{ route('password.request') }}">Lupa password?</a>@endif
        </div>
        <x-primary-button class="w-full">Masuk ke workspace <x-icon name="arrow-right" class="h-4 w-4" /></x-primary-button>
    </form>
    @if (Route::has('register'))<p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-500">Belum punya akun? <a class="auth-link" href="{{ route('register') }}">Buat akun</a></p>@endif
</x-guest-layout>
