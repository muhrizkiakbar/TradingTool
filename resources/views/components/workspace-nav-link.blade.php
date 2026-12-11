@props(['href', 'active' => false, 'icon', 'label', 'hint' => null])

<a href="{{ $href }}" @if($active) aria-current="page" @endif {{ $attributes->class(['workspace-nav-link', 'is-active' => $active]) }}>
    <x-icon :name="$icon" class="h-5 w-5 shrink-0" />
    <span class="min-w-0 flex-1">{{ $label }}</span>
    @if($hint)<span class="workspace-nav-hint">{{ $hint }}</span>@endif
    @if($active)<span class="workspace-nav-indicator" aria-hidden="true"></span>@endif
</a>
