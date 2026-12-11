<section>
    <header class="workspace-panel-heading">
        <div><h2 class="workspace-panel-title">Informasi akun</h2><p class="workspace-panel-subtitle">Perbarui nama dan alamat email Anda.</p></div>
    </header>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>
    <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
        @csrf
        @method('patch')
        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input id="name" name="name" type="text" class="mt-2 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>
        <div>
            <x-input-label for="email" value="Alamat email" />
            <x-text-input id="email" name="email" type="email" class="mt-2 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />
            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="mt-3 text-sm text-slate-600">Email Anda belum diverifikasi. <button form="send-verification" class="auth-link">Kirim ulang tautan verifikasi</button></p>
                @if (session('status') === 'verification-link-sent')<p role="status" class="form-status mt-3">Tautan verifikasi baru sudah dikirim ke email Anda.</p>@endif
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-4">
            <x-primary-button>Simpan perubahan</x-primary-button>
            @if (session('status') === 'profile-updated')<p role="status" class="text-sm text-emerald-700">Perubahan tersimpan.</p>@endif
        </div>
    </form>
</section>
