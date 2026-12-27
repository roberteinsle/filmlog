<div @if ($isLoadingCollections) wire:poll.5s @endif>
    <nav class="mb-3 text-sm text-stone-400" aria-label="Pfad">
        <a href="{{ route('review') }}" wire:navigate class="inline-flex min-h-11 items-center hover:text-amber-300">Rückblick</a>
        <span aria-hidden="true">›</span> <span aria-current="page">Lücken</span>
    </nav>
    <x-page-header title="Lücken">Filmreihen, von denen du schon Teile gesehen hast, aber noch nicht alle erschienenen. Gilt für dein ganzes Tagebuch.</x-page-header>

    @if ($pendingCollections > 0)
        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-lg border border-stone-800 px-3 py-2 text-sm text-stone-400">
            @if ($isLoadingCollections)
                <span>Filmreihen werden geladen … noch {{ $pendingCollections }}.</span>
            @else
                <span>{{ $pendingCollections }} {{ $pendingCollections === 1 ? 'Filmreihe ist' : 'Filmreihen sind' }} noch nicht geladen (passiert sonst nachts).</span>
                <button type="button" wire:click="loadCollections" class="min-h-11 text-amber-300 hover:text-amber-200">Jetzt laden</button>
            @endif
        </div>
    @endif

    @if ($gaps->isEmpty())
        <p class="text-sm text-stone-500">Keine Lücken gefunden.</p>
    @else
        <ul class="space-y-5">
            @foreach ($gaps as $gap)
                <li wire:key="gap-{{ $gap['collection']->id }}">
                    <p class="flex items-baseline justify-between gap-3">
                        <span class="font-medium">{{ $gap['collection']->name }}</span>
                        <span class="shrink-0 text-sm text-stone-500">{{ $gap['seen'] }} von {{ $gap['released'] }} gesehen</span>
                    </p>
                    <ul class="mt-2 flex gap-3 overflow-x-auto pb-1">
                        @foreach ($gap['missing'] as $part)
                            <li wire:key="part-{{ $part['id'] }}" class="w-20 shrink-0">
                                <a href="{{ route('movie', $part['id']) }}" wire:navigate class="group block">
                                    <x-poster :path="$part['poster_path']" :alt="$part['title']" size="w154" class="w-20" />
                                    <span class="mt-1 line-clamp-2 text-xs text-stone-400 group-hover:text-amber-300">{{ $part['title'] }}</span>
                                    <span class="text-xs text-stone-500">{{ substr((string) $part['release_date'], 0, 4) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    @endif
</div>
