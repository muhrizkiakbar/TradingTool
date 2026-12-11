<x-guest-layout>
    <x-auth-heading title="Lupa password?" description="Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat password baru." />
    <x-auth-session-status class="mb-5" :status="session('status')" />
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="email" value="Alamat email" />
            <x-text-input id="email" class="mt-2 block w-full" type="email" name="email" :value="old('email')" placeholder="nama@email.com" required autofocus autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <x-primary-button class="w-full">Kirim tautan reset</x-primary-button>
    </form>
    <p class="mt-6 text-center"><a class="auth-link" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</x-guest-layout>
