@props(['name', 'class' => 'h-5 w-5'])

<svg {{ $attributes->merge(['class' => $class]) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('chart')
            <path d="M4 4v16h16M7 14l4-4 4 3 5-7M16 6h4v4" />
            @break
        @case('journal')
            <path d="M7 3h12a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H7a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3ZM4 17h16M8 7h8M8 11h5" />
            @break
        @case('calculator')
            <rect x="5" y="3" width="14" height="18" rx="2" /><path d="M8 7h8M8 11h1m6 0h1m-8 4h1m6 0h1m-8 3h1m6 0h1" />
            @break
        @case('sigma')
            <path d="M19 4H5l7 8-7 8h14M19 4v3m0 10v3" />
            @break
        @case('activity')
            <path d="M3 12h4l3-8 4 16 3-8h4" />
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01" />
            @break
        @case('news')
            <path d="M4 5h13v14H4zM17 8h3v10a1 1 0 0 1-1 1h-2M7 9h7M7 13h7M7 17h4" />
            @break
        @case('globe')
            <circle cx="12" cy="12" r="9" /><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18" />
            @break
        @case('target')
            <circle cx="12" cy="12" r="8" /><circle cx="12" cy="12" r="4" /><path d="M12 10v4m-2-2h4" />
            @break
        @case('book')
            <path d="M12 5c-3-2-6-2-9-1v15c3-1 6-1 9 1m0-15c3-2 6-2 9-1v15c-3-1-6-1-9 1V5Z" />
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
            @break
        @case('close')
            <path d="m6 6 12 12M6 18 18 6" />
            @break
        @case('logout')
            <path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4m6-13 5 5-5 5m-5-5h10" />
            @break
        @case('arrow-right')
            <path d="M4 12h16m-6-6 6 6-6 6" />
            @break
        @case('chevron-right')
            <path d="m9 5 7 7-7 7" />
            @break
        @case('shield')
            <path d="M12 3 4 6v6c0 4 4 7 8 9 4-2 8-5 8-9V6l-8-3Z" /><path d="m8 12 3 3 5-6" />
            @break
        @case('print')
            <path d="M7 8V3h10v5M7 17H4V9h16v8h-3M7 14h10v7H7v-7ZM17 11h.01" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('info')
            <circle cx="12" cy="12" r="9" /><path d="M12 11v6m0-10h.01" />
            @break
        @case('lock')
            <rect x="5" y="10" width="14" height="11" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2" />
            @break
        @case('bookmark')
            <path d="M6 4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v17l-6-4-6 4V4Z" />
            @break
        @case('trash')
            <path d="M4 7h16M10 11v6m4-6v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3" />
            @break
        @case('search')
            <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
            @break
        @case('check')
            <path d="m5 12 5 5L20 7" />
            @break
        @case('arrow-left')
            <path d="M20 12H4m6-6-6 6 6 6" />
            @break
        @case('refresh')
            <path d="M20 11a8 8 0 0 0-14.5-3M4 4v4h4M4 13a8 8 0 0 0 14.5 3M20 20v-4h-4" />
            @break
        @case('eye')
            <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z" /><circle cx="12" cy="12" r="2.5" />
            @break
        @case('copy')
            <rect x="9" y="9" width="11" height="11" rx="2" /><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
            @break
        @case('home')
            <path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z" />
            @break
        @case('layers')
            <path d="m12 3 9 4.5-9 4.5-9-4.5L12 3Zm-9 9 9 4.5 9-4.5M3 16.5 12 21l9-4.5" />
            @break
    @endswitch
</svg>
