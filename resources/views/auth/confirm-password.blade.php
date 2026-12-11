<x-guest-layout>
    <x-auth-heading title="Konfirmasi password." description="Masukkan password akun Anda sebelum melanjutkan." />
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="password" value="Password akun" />
            <x-password-input id="password" required autofocus />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <x-primary-button class="w-full">Konfirmasi dan lanjutkan</x-primary-button>
    </form>
</x-guest-layout>
