<section aria-labelledby="market-news-title" class="workspace-panel-flush">
    <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
        <h2 id="market-news-title" tabindex="-1" class="text-xl font-bold tracking-tight">Berita pasar</h2>
        <span class="text-xs font-medium text-slate-600">Terbaru dahulu</span>
    </header>
    @if ($newsSources)
        <details class="group border-b border-slate-200 bg-slate-50">
            <summary class="flex min-h-11 items-center justify-between gap-3 px-5 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50"><span class="flex items-center gap-2"><x-icon name="globe" class="h-4 w-4" />Katalog sumber berita ({{ count($newsSources) }})</span><x-icon name="chevron-right" class="h-4 w-4 group-open:rotate-90" /></summary>
            <ul class="divide-y divide-slate-200 px-5 pb-2 text-sm">
                @foreach ($newsSources as $source)
                    <li class="py-2">@if (!empty($source['site']))<a href="{{ $source['site'] }}" target="_blank" rel="noopener noreferrer" class="font-bold text-teal-800 underline underline-offset-2">{{ $source['name'] }}</a>@else<strong>{{ $source['name'] }}</strong>@endif
                        @isset($source['focus'])<p class="mt-0.5 text-xs text-slate-600">{{ $source['focus'] }}</p>@endisset
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
    <ol class="divide-y divide-slate-200">
        @forelse ($newsItems as $item)
            <li class="px-5 py-4">
                <article>
                    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1 text-xs"><span class="font-bold text-teal-800">{{ $item['source'] }}</span>
                        @if ($item['published_at'])<time class="text-slate-600" datetime="{{ $item['published_at']->toIso8601String() }}">{{ $item['published_at']->locale('id')->translatedFormat('j M · H:i T') }}</time>@endif
                    </div>
                    <h3 class="mt-1"><a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" @class(['block break-words font-bold tracking-tight hover:text-teal-800 hover:underline', 'text-xl leading-snug' => $loop->first, 'text-base leading-snug' => ! $loop->first])>{{ $item['title'] }} <x-icon name="arrow-right" class="inline h-3.5 w-3.5 -rotate-45 text-teal-700" /><span class="sr-only"> (buka sumber di tab baru)</span></a></h3>
                    @if ($item['summary'] !== '')<p @class(['mt-1.5 text-sm leading-relaxed text-slate-600', 'line-clamp-2' => ! $loop->first])>{{ $item['summary'] }}</p>@endif
                </article>
            </li>
        @empty
            <li class="px-5 py-10"><h3 class="font-bold">Berita belum tersedia</h3><p class="mt-1 text-sm text-slate-600">{{ $newsAvailable ? 'Belum ada artikel yang dapat ditampilkan.' : 'Coba lagi nanti atau buka penerbit melalui katalog sumber.' }}</p></li>
        @endforelse
    </ol>
</section>
