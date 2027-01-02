<div class="space-y-6 pb-16 md:pb-0">
    <div class="space-y-3">
        <x-status-banner :status="$status">
            @if ($status->state === \App\Services\WatchState::Seen)
                <x-slot:details>
                    <ol class="divide-y divide-emerald-200/10">
                        @foreach ($this->viewings as $viewing)
                            @php($watchedAt = $viewing->watched_at->timezone(config('app.timezone')))
                            <li wire:key="banner-viewing-{{ $viewing->id }}" class="flex items-start gap-3 py-2">
                                <div class="min-w-0 flex-1">
                                    <p>
                                        <span class="font-medium">{{ $watchedAt->translatedFormat('D, d.m.Y') }}</span>
                                        @if ($viewing->rating !== null)
                                            · <span class="font-semibold">{{ $viewing->rating }}</span><span class="opacity-60">/10</span>
                                        @endif
                                        · {{ $viewing->companions->isEmpty() ? 'allein' : 'mit '.$viewing->companions->pluck('name')->join(', ', ' und ') }}
                                        @if ($viewing->source !== 'manual')
                                            <span class="ml-1 rounded border border-emerald-200/20 px-1 text-xs opacity-70">{{ ucfirst($viewing->source) }}</span>
                                        @endif
                                    </p>
                                    @if ($viewing->note)
                                        <p class="italic opacity-80">„{{ $viewing->note }}“</p>
                                    @endif
                                </div>
                                <div class="-my-2 flex shrink-0 flex-col items-end text-sm sm:flex-row">
                                    <button type="button" wire:click="editViewing({{ $viewing->id }})" class="min-h-11 pl-3 opacity-80 hover:opacity-100">Bearbeiten</button>
                                    <button type="button" wire:click="deleteViewing({{ $viewing->id }})" wire:confirm="Sichtung vom {{ $watchedAt->format('d.m.Y') }} löschen?" class="min-h-11 pl-3 text-red-300 hover:text-red-200">Löschen</button>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </x-slot:details>
            @endif
        </x-status-banner>

        @if ($movie)
            {{-- Am Handy fest über der Tableiste (Höhe h-16), damit der Hauptknopf in Daumennähe liegt. --}}
            <div class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-10 flex gap-2 border-t border-stone-800 bg-stone-950/95 px-4 py-2.5 backdrop-blur md:static md:justify-end md:border-0 md:bg-transparent md:p-0 md:backdrop-blur-none">
                <livewire:add-to-list :tmdb-id="$tmdbId" :key="'add-to-list-'.$tmdbId" />
                <button type="button" wire:click="openViewingDialog" class="inline-flex min-h-11 flex-1 md:flex-none items-center justify-center gap-2 rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-stone-950 transition hover:bg-amber-300">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7" /></svg>
                    {{ $status->state === \App\Services\WatchState::Seen ? 'Wieder gesehen' : 'Gesehen' }}
                </button>
            </div>
        @endif
    </div>

    @if ($showViewingDialog)
        <x-modal :title="$form->viewing ? 'Sichtung vom '.$form->viewing->watched_at->timezone(config('app.timezone'))->format('d.m.Y').' bearbeiten' : ($details->title ?? $movie->title).' gesehen'" close="closeViewingDialog">
            <x-viewing-form :companions="$this->companions" submit="saveViewing" cancel="closeViewingDialog" />
        </x-modal>
    @endif

    @if ($askRemoveFromWatchlist)
        <x-modal title="Von der Watchlist nehmen?" close="keepOnWatchlist">
            <p class="text-sm text-stone-400">Die Sichtung ist gespeichert. Der Film steht noch auf deiner Watchlist.</p>
            <div class="mt-5 flex gap-2 sm:justify-end">
                <button type="button" wire:click="keepOnWatchlist" class="min-h-11 flex-1 rounded-lg px-4 py-2 text-sm text-stone-300 hover:text-stone-100 sm:flex-none">Drauflassen</button>
                <button type="button" wire:click="removeFromWatchlist" class="min-h-11 flex-1 rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-stone-950 transition hover:bg-amber-300 sm:flex-none">Entfernen</button>
            </div>
        </x-modal>
    @endif

    @if ($error)
        <x-load-error>{{ $error }}</x-load-error>
    @endif

    @if ($details)
        <section class="flex flex-col gap-6 sm:flex-row">
            <x-poster :path="$details->posterPath" :alt="$details->title" size="w342" class="mx-auto w-44 shrink-0 shadow-lg shadow-black/40 sm:mx-0 sm:w-52" />

            <div class="min-w-0 flex-1 space-y-4">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">
                        {{ $details->title }}
                        @if ($details->year)
                            <span class="font-normal text-stone-500">({{ $details->year }})</span>
                        @endif
                    </h1>
                    @if ($details->originalTitle)
                        <p class="mt-1 text-sm text-stone-500">Originaltitel: {{ $details->originalTitle }}</p>
                    @endif
                    @if ($details->tagline)
                        <p class="mt-2 text-stone-400 italic">{{ $details->tagline }}</p>
                    @endif
                </div>

                <dl class="flex flex-wrap gap-2 text-sm">
                    @if ($runtime = \App\Livewire\MovieShow::formatRuntime($details->runtime))
                        <div class="rounded-md bg-stone-800 px-2.5 py-1"><dt class="sr-only">Laufzeit</dt><dd>{{ $runtime }}</dd></div>
                    @endif
                    <div class="rounded-md bg-stone-800 px-2.5 py-1">
                        <dt class="sr-only">Altersfreigabe</dt>
                        <dd>{{ $details->fsk !== null ? 'FSK '.$details->fsk : 'FSK unbekannt' }}</dd>
                    </div>
                    @if ($details->voteAverage !== null && $details->voteCount > 0)
                        <div class="rounded-md bg-stone-800 px-2.5 py-1">
                            <dt class="sr-only">TMDB-Bewertung</dt>
                            <dd>TMDB {{ number_format($details->voteAverage, 1, ',', '') }} <span class="text-stone-400">({{ number_format($details->voteCount, 0, ',', '.') }} Stimmen)</span></dd>
                        </div>
                    @endif
                    @foreach ($details->genres as $genre)
                        <div class="rounded-md border border-stone-700 px-2.5 py-1 text-stone-300"><dt class="sr-only">Genre</dt><dd>{{ $genre }}</dd></div>
                    @endforeach
                </dl>

                @if ($details->directors !== [])
                    <p class="text-sm text-stone-400">
                        Regie: <span class="text-stone-200">{{ collect($details->directors)->pluck('name')->join(', ') }}</span>
                    </p>
                @endif

                @if ($details->trailerKey)
                    <a href="https://www.youtube.com/watch?v={{ $details->trailerKey }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 min-h-11 rounded-lg border border-stone-700 px-3 py-1.5 text-sm text-stone-200 transition hover:border-stone-500">
                        <svg class="size-4 text-red-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23 7.2a3 3 0 0 0-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 0 0 1 7.2 31 31 0 0 0 .5 12a31 31 0 0 0 .5 4.8 3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1c.4-1.6.5-4.8.5-4.8s0-3.2-.5-4.8zM9.75 15.02V8.98L15.5 12l-5.75 3.02z" /></svg>
                        Trailer auf YouTube
                    </a>
                @endif

                <div class="space-y-2 text-sm">
                    @php($yourProviders = collect($details->streamingProviders)->whereIn('id', $subscribedProviderIds)->values())
                    @if ($yourProviders->isNotEmpty() || $movie?->on_plex || $subscribedProviderIds !== [])
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-stone-400">Für dich</span>
                            @foreach ($yourProviders as $provider)
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-sky-500/15 py-1 pr-2.5 pl-1 text-sky-200">
                                    <x-provider-logo :path="$provider['logo_path']" />
                                    {{ $provider['name'] }} <span class="text-xs text-sky-300/70">im Abo</span>
                                </span>
                            @endforeach
                            @if ($movie?->on_plex)
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-amber-400/15 py-1 pr-2.5 pl-1 font-medium text-amber-200">
                                    <x-plex-icon />
                                    Auf Plex vorhanden
                                </span>
                            @endif
                            @if ($yourProviders->isEmpty() && ! $movie?->on_plex)
                                <span class="text-stone-500">nicht in deinen Abos und nicht auf Plex</span>
                            @endif
                        </div>
                    @endif

                    @if ($plexIsConfigured)
                        <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                            <button type="button" wire:click="syncWithPlex" wire:loading.attr="disabled" wire:target="syncWithPlex"
                                    class="inline-flex min-h-11 items-center gap-1.5 text-sm text-stone-400 transition hover:text-stone-200 disabled:opacity-50">
                                <svg class="size-3.5" wire:loading.class="animate-spin" wire:target="syncWithPlex" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36M21 3v6h-6" /></svg>
                                <x-loading-label target="syncWithPlex" busy="Wird abgeglichen …">Mit Plex abgleichen</x-loading-label>
                            </button>
                            @if ($plexMessage)
                                <span class="text-stone-400" role="status">{{ $plexMessage }}</span>
                            @endif
                        </p>
                    @endif

                    @if ($details->streamingProviders !== [])
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-stone-400">Streamt bei</span>
                            @foreach ($details->streamingProviders as $provider)
                                <span @class([
                                    'inline-flex items-center gap-1.5 rounded-md bg-stone-800 py-1 pr-2.5 pl-1',
                                    'ring-1 ring-sky-500/60' => in_array($provider['id'], $subscribedProviderIds, true),
                                ])>
                                    <x-provider-logo :path="$provider['logo_path']" />
                                    {{ $provider['name'] }}
                                </span>
                            @endforeach
                        </div>
                    @elseif (! $movie?->on_plex)
                        <p class="text-stone-500">Aktuell bei keinem Streaming-Abo in Deutschland.</p>
                    @endif

                    @if ($details->providersLink)
                        <a href="{{ $details->providersLink }}" target="_blank" rel="noopener noreferrer" class="inline-block text-xs text-stone-500 underline-offset-2 hover:text-stone-300 hover:underline">
                            Alle Angebote (Leihen, Kaufen) bei TMDB / JustWatch
                        </a>
                    @endif
                </div>
            </div>
        </section>

        @if ($details->overview)
            <section>
                <h2 class="mb-2 text-sm font-medium tracking-wide text-stone-500 uppercase">Inhalt</h2>
                <p class="leading-relaxed text-stone-300">{{ $details->overview }}</p>
            </section>
        @endif

        @if ($details->cast !== [])
            <section>
                <h2 class="mb-3 text-sm font-medium tracking-wide text-stone-500 uppercase">Besetzung</h2>
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($details->cast as $person)
                        <li class="flex items-center gap-3">
                            <div class="size-10 shrink-0 overflow-hidden rounded-full bg-stone-800">
                                @if ($person['profile_path'])
                                    <img src="{{ rtrim(config('services.tmdb.image_base_url'), '/').'/w92'.$person['profile_path'] }}" alt="" class="size-full object-cover" loading="lazy" onerror="this.remove()">
                                @endif
                            </div>
                            <div class="min-w-0 text-sm">
                                <p class="truncate text-stone-200">{{ $person['name'] }}</p>
                                @if ($person['character'] !== '')
                                    <p class="truncate text-stone-500">{{ $person['character'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($collection && count($collection->parts) > 1)
            <section>
                <h2 class="mb-3 text-sm font-medium tracking-wide text-stone-500 uppercase">{{ $collection->name }}</h2>
                <ol class="flex gap-3 overflow-x-auto pb-2">
                    @foreach ($collection->parts as $part)
                        @php($isCurrent = $part['id'] === $tmdbId)
                        <li wire:key="part-{{ $part['id'] }}" class="w-24 shrink-0">
                            <a href="{{ route('movie', $part['id']) }}" wire:navigate @if ($isCurrent) aria-current="page" @endif class="group block">
                                <x-poster :path="$part['poster_path']" :alt="$part['title']" size="w154" :class="\Illuminate\Support\Arr::toCssClasses(['w-24', 'ring-2 ring-amber-400' => $isCurrent])" />
                                <span class="mt-1.5 flex items-start gap-1.5">
                                    <x-status-dot :status="$collectionStatuses[$part['id']]" class="mt-1" />
                                    <span @class(['line-clamp-2 text-xs', 'text-amber-300' => $isCurrent, 'text-stone-300 group-hover:text-amber-300' => ! $isCurrent])>{{ $part['title'] }}</span>
                                </span>
                                <span class="ml-4 text-xs text-stone-500">{{ $part['release_date'] ? substr($part['release_date'], 0, 4) : 'angekündigt' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <p class="text-xs text-stone-500">Filmdaten und Bilder: TMDB. Dieses Produkt verwendet die TMDB-API, ist aber nicht von TMDB unterstützt oder zertifiziert.</p>
    @elseif ($movie)
        <h1 class="text-2xl font-semibold tracking-tight">{{ $movie->title }} @if ($movie->year)<span class="font-normal text-stone-500">({{ $movie->year }})</span>@endif</h1>
    @endif
</div>
