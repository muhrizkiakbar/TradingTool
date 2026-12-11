<section>
    <header class="workspace-panel-heading"><div><h2 class="workspace-panel-title">Ganti password</h2><p class="workspace-panel-subtitle">Gunakan password yang panjang dan tidak dipakai di akun lain.</p></div></header>
    <form method="post" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        @method('put')
        <div>
            <x-input-label for="update_password_current_password" value="Password saat ini" />
            <x-password-input id="update_password_current_password" name="current_password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="update_password_password" value="Password baru" />
            <x-password-input id="update_password_password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="update_password_password_confirmation" value="Ulangi password baru" />
            <x-password-input id="update_password_password_confirmation" name="password_confirmation" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>
        <div class="flex flex-wrap items-center gap-4">
            <x-primary-button>Simpan password</x-primary-button>
            @if (session('status') === 'password-updated')<p role="status" class="text-sm text-emerald-700">Password berhasil diganti.</p>@endif
        </div>
    </form>
</section>
