<section class="space-y-5">
    <header><h2 class="workspace-panel-title text-red-800">Hapus akun</h2><p class="workspace-panel-subtitle">Tindakan ini menghapus akun Anda secara permanen. Simpan salinan data yang masih dibutuhkan sebelum melanjutkan.</p></header>
    <x-danger-button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">Hapus akun</x-danger-button>
    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 sm:p-8">
            @csrf
            @method('delete')
            <h2 class="workspace-panel-title">Hapus akun ini?</h2>
            <p class="workspace-panel-subtitle">Akun yang sudah dihapus tidak bisa dipulihkan. Masukkan password untuk mengonfirmasi.</p>
            <div class="mt-5">
                <x-input-label for="delete_account_password" value="Password akun" />
                <x-password-input id="delete_account_password" required />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                <x-danger-button>Ya, hapus akun</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
