<x-app-layout>
    <x-slot name="header">
        <div><h1>Profil akun</h1><p class="mt-2 text-sm text-slate-500">Kelola informasi pribadi dan password Anda.</p></div>
    </x-slot>
    <div class="workspace-page space-y-6">
        <div class="workspace-panel"><div class="max-w-xl">@include('profile.partials.update-profile-information-form')</div></div>
        <div class="workspace-panel"><div class="max-w-xl">@include('profile.partials.update-password-form')</div></div>
        <div class="workspace-panel border-red-200"><div class="max-w-xl">@include('profile.partials.delete-user-form')</div></div>
    </div>
</x-app-layout>
