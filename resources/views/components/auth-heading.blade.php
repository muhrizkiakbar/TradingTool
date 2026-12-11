@props(['title', 'description' => null])

<div class="auth-heading">
    <p class="workspace-eyebrow">Akun Trading Tool</p>
    <h1>{{ $title }}</h1>
    @if($description)<p>{{ $description }}</p>@endif
</div>
