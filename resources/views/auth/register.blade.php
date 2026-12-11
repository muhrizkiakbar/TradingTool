<x-guest-layout>
    <x-auth-heading title="Buat akun Anda." description="Simpan jurnal dan rencana trading dalam akun pribadi." />
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input id="name" class="mt-2 block w-full" type="text" name="name" :value="old('name')" placeholder="Nama Anda" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" value="Alamat email" />
            <x-text-input id="email" class="mt-2 block w-full" type="email" name="email" :value="old('email')" placeholder="nama@email.com" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Password" />
            <x-password-input id="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Ulangi password" />
            <x-password-input id="password_confirmation" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <x-primary-button class="w-full">Buat akun <x-icon name="arrow-right" class="h-4 w-4" /></x-primary-button>
    </form>
    <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-500">Sudah punya akun? <a class="auth-link" href="{{ route('login') }}">Masuk</a></p>
</x-guest-layout>
