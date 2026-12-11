@props(['id', 'name' => 'password', 'autocomplete' => 'current-password'])

<div x-data="{ visible: false }" class="password-field">
    <input id="{{ $id }}" name="{{ $name }}" type="password" :type="visible ? 'text' : 'password'" autocomplete="{{ $autocomplete }}" {{ $attributes->class(['form-input w-full pr-24']) }}>
    <button type="button" @click="visible = !visible" :aria-pressed="visible" :aria-label="visible ? 'Sembunyikan password' : 'Tampilkan password'" aria-controls="{{ $id }}" class="password-toggle" x-text="visible ? 'Sembunyikan' : 'Lihat'">Lihat</button>
</div>
