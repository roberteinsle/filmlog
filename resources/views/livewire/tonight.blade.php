@php
    $result = $this->result;
    $selectedIds = $this->selectedCompanions->modelKeys();
@endphp

<div x-data="{ filtersOpen: false }">
    <x-page-header title="Heute Abend">Drei ungesehene Filme, passend zu deiner Auswahl.</x-page-header>

    <div class="rounded-xl border border-stone-800 bg-stone-900/40">
        <button type="button" x-ref="filterToggle" x-on:click="filtersOpen = ! filtersOpen" x-bind:aria-expanded="filtersOpen" aria-expanded="false" aria-controls="tonight-filters"
                class="flex min-h-12 w-full items-center gap-3 rounded-xl px-4 py-2.5 text-left transition hover:bg-stone-900">
            <span class="min-w-0 flex-1 text-sm text-stone-200">
                <span class="sr-only">Auswahl:</span>
                {{ implode(' · ', $this->criteriaSummary) }}
            </span>
            <span class="flex shrink-0 items-center gap-1 text-sm font-medium text-amber-300">
                <span x-text="filtersOpen ? 'Schließen' : 'Ändern'">Ändern</span>
                <svg class="size-5 transition-transform" x-bind:class="filtersOpen && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6" /></svg>
            </span>
        </button>

        <div id="tonight-filters" x-show="filtersOpen" x-cloak x-collapse>
            <div class="space-y-5 border-t border-stone-800 px-4 py-4">
                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-stone-400">Woher?</legend>
                    <div class="inline-flex rounded-full border border-stone-700 p-0.5" role="radiogroup">
                        @foreach (['watchlist' => 'Watchlist', 'plex' => 'Plex-Bibliothek'] as $sourceKey => $sourceLabel)
                            <button type="button" role="radio" aria-checked="{{ $source === $sourceKey ? 'true' : 'false' }}" wire:click="chooseSource('{{ $sourceKey }}')"
                                    @class([
                                        'inline-flex min-h-10 items-center gap-1.5 rounded-full px-3.5 py-1.5 text-sm transition sm:min-h-0',
                                        'bg-amber-400 font-medium text-stone-950' => $source === $sourceKey,
                                        'text-stone-300 hover:text-stone-100' => $source !== $sourceKey,
                                    ])>
                                @if ($sourceKey === 'plex')<x-plex-icon class="size-4" />@endif
                                {{ $sourceLabel }}
                            </button>
                        @endforeach
                    </div>
                </fieldset>

                @if ($source === 'watchlist')
                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-stone-400">Bei welchem Abo?</legend>
                        @if ($this->subscriptions->isEmpty())
                            <a href="{{ route('settings') }}" wire:navigate class="text-sm text-stone-500 underline-offset-2 hover:text-stone-300 hover:underline">Streaming-Abos in den Einstellungen wählen</a>
                        @else
                            <div class="flex flex-wrap gap-2">
                                <x-choice-chip wire:click="chooseAllProviders" :active="$this->selectedProviderIds === []">egal</x-choice-chip>
                                @foreach ($this->subscriptions as $subscription)
                                    <x-choice-chip wire:key="provider-{{ $subscription->provider_id }}" wire:click="toggleProvider({{ $subscription->provider_id }})" :active="in_array($subscription->provider_id, $this->selectedProviderIds, true)" class="gap-1.5 pl-1.5!">
                                        <x-provider-logo :path="$subscription->logo_path" class="rounded-full" />
                                        {{ $subscription->name }}
                                    </x-choice-chip>
                                @endforeach
                            </div>
                        @endif
                    </fieldset>
                @endif

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-stone-400">Mit wem?</legend>
                    <div class="flex flex-wrap gap-2">
                        <x-choice-chip wire:click="chooseAlone" :active="$selectedIds === []">Allein</x-choice-chip>
                        @foreach ($this->companions as $companion)
                            <x-choice-chip wire:key="companion-{{ $companion->id }}" wire:click="toggleCompanion({{ $companion->id }})" :active="in_array($companion->id, $selectedIds, true)">
                                {{ $companion->name }}@if ($companion->max_fsk !== null)<span class="ml-1 text-xs opacity-60">FSK {{ $companion->max_fsk }}</span>@endif
                            </x-choice-chip>
                        @endforeach
                        @if ($this->companions->isEmpty())
                            <a href="{{ route('settings') }}" wire:navigate class="self-center text-sm text-stone-500 underline-offset-2 hover:text-stone-300 hover:underline">Begleitungen anlegen</a>
                        @endif
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-stone-400">Wie viel Zeit?</legend>
                    <div class="flex flex-wrap gap-2">
                        <x-choice-chip wire:click="chooseTime('100')" :active="$time === '100'">unter 100 Min.</x-choice-chip>
                        <x-choice-chip wire:click="chooseTime('130')" :active="$time === '130'">unter 130 Min.</x-choice-chip>
                        <x-choice-chip wire:click="chooseTime('')" :active="$time === ''">egal</x-choice-chip>
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-stone-400">Worauf hast du Lust?</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($moods as $moodKey => $moodOption)
                            <x-choice-chip wire:key="mood-{{ $moodKey }}" wire:click="chooseMood('{{ $moodKey }}')" :active="$mood === $moodKey">{{ $moodOption['label'] }}</x-choice-chip>
                        @endforeach
                        <x-choice-chip wire:click="chooseMood('')" :active="$mood === ''">egal</x-choice-chip>
                    </div>
                </fieldset>

                <button type="button" x-on:click="filtersOpen = false; $refs.filterToggle.focus()" class="min-h-11 w-full rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-stone-950 transition hover:bg-amber-300 sm:w-auto">Vorschläge ansehen</button>
            </div>
        </div>
    </div>

    <section class="mt-6" aria-live="polite">
        <div class="mb-3 flex items-baseline justify-between gap-3">
            <h2 class="text-sm font-medium tracking-wide text-stone-500 uppercase">Vorschläge</h2>
            @if ($result['candidates'] > 0)
                <p class="text-xs text-stone-500">
                    aus {{ $result['candidates'] }} passenden {{ $result['candidates'] === 1 ? 'Film' : 'Filmen' }}@if ($this->maxFsk !== null) · bis FSK {{ $this->maxFsk }}@endif
                </p>
            @endif
        </div>

        @if ($notice)
            <p class="mb-3 text-sm text-amber-300">{{ $notice }}</p>
        @endif

        @if ($this->moviesWithoutProviders > 0)
            @if ($this->isWaitingForProviders)
                <p wire:poll.3s="checkProviders" class="mb-3 text-sm text-amber-300">Für {{ $this->moviesWithoutProviders }} Watchlist-{{ $this->moviesWithoutProviders === 1 ? 'Film' : 'Filme' }} werden die Streaming-Infos gerade geladen …</p>
            @else
                <p class="mb-3 text-sm text-stone-400">Für {{ $this->moviesWithoutProviders }} Watchlist-{{ $this->moviesWithoutProviders === 1 ? 'Film' : 'Filme' }} fehlen noch die Streaming-Infos. Filmlog holt sie spätestens in der Nacht nach.</p>
            @endif
        @endif

        @if ($result['suggestions']->isEmpty())
            <x-placeholder>
                Kein ungesehener Film passt dazu.
                @if ($source === 'plex')
                    Lockere die <button type="button" x-on:click="filtersOpen = true; $refs.filterToggle.focus()" class="text-amber-300 underline-offset-2 hover:underline">Auswahl</button> oder gleich deine Plex-Bibliothek in den <a href="{{ route('settings') }}" wire:navigate class="text-amber-300 underline-offset-2 hover:underline">Einstellungen</a> ab.
                @else
                    Lockere die <button type="button" x-on:click="filtersOpen = true; $refs.filterToggle.focus()" class="text-amber-300 underline-offset-2 hover:underline">Auswahl</button>, füll deine <a href="{{ route('lists') }}" wire:navigate class="text-amber-300 underline-offset-2 hover:underline">Watchlist</a> oder schalte auf Plex-Bibliothek um.
                @endif
            </x-placeholder>
        @else
            <ul class="grid gap-4 sm:grid-cols-3" wire:loading.class="opacity-60" wire:target="chooseSource, chooseAllProviders, toggleProvider, chooseAlone, toggleCompanion, chooseTime, chooseMood, otherSuggestions, nowPlaying">
                @foreach ($result['suggestions'] as $movie)
                    <li wire:key="suggestion-{{ $movie->tmdb_id }}" class="flex gap-4 rounded-xl border border-stone-800 bg-stone-900/40 p-3 sm:flex-col">
                        <a href="{{ route('movie', $movie->tmdb_id) }}" wire:navigate class="shrink-0">
                            <x-poster :path="$movie->poster_path" :alt="$movie->title" size="w342" class="w-24 sm:w-full" />
                        </a>
                        <div class="flex min-w-0 flex-1 flex-col">
                            <a href="{{ route('movie', $movie->tmdb_id) }}" wire:navigate class="font-medium hover:text-amber-300">{{ $movie->title }}</a>
                            <p class="mt-0.5 text-sm text-stone-500">
                                {{ collect([
                                    $movie->year,
                                    \App\Livewire\MovieShow::formatRuntime($movie->runtime),
                                    $movie->fsk !== null ? 'FSK '.$movie->fsk : null,
                                    $movie->vote_average !== null && $movie->vote_count > 0 ? 'TMDB '.number_format($movie->vote_average, 1, ',', '') : null,
                                ])->filter(fn ($part) => $part !== null)->join(' · ') }}
                            </p>
                            <p class="mt-1 flex flex-wrap gap-1 text-xs">
                                @if ($movie->watchlist_rank !== null)
                                    <span class="rounded bg-stone-800 px-1.5 py-0.5 text-stone-300">Watchlist</span>
                                @endif
                                @foreach ($this->subscriptionsByMovie[$movie->tmdb_id] ?? [] as $subscription)
                                    <span class="inline-flex items-center gap-1 rounded bg-sky-500/15 py-0.5 pr-1.5 pl-0.5 text-sky-200">
                                        <x-provider-logo :path="$subscription->logo_path" class="size-4" />
                                        {{ $subscription->name }}
                                    </span>
                                @endforeach
                                @if ($movie->on_plex)
                                    <span class="inline-flex items-center gap-1 rounded bg-amber-400/15 py-0.5 pr-1.5 pl-0.5 text-amber-200">
                                        <x-plex-icon class="size-4" />
                                        Plex
                                    </span>
                                @endif
                            </p>
                            <div class="mt-auto pt-3">
                                <button type="button" wire:click="nowPlaying({{ $movie->tmdb_id }})" wire:loading.attr="disabled" wire:target="nowPlaying"
                                        class="min-h-11 w-full rounded-lg bg-amber-400 px-3 py-2 text-sm font-semibold text-stone-950 transition hover:bg-amber-300 disabled:opacity-60">
                                    <span wire:loading.remove wire:target="nowPlaying({{ $movie->tmdb_id }})">Läuft gerade</span>
                                    <span wire:loading wire:target="nowPlaying({{ $movie->tmdb_id }})">Wird eingetragen …</span>
                                </button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4 text-center">
                <button type="button" wire:click="otherSuggestions" class="min-h-11 rounded-lg border border-stone-700 px-4 py-2 text-sm text-stone-300 hover:border-stone-500"><x-loading-label target="otherSuggestions" busy="Wird geladen …">Andere Vorschläge</x-loading-label></button>
            </div>
        @endif
    </section>

    @if ($showViewingDialog && $form->viewing && $nowPlayingMovie)
        <x-modal :title="'„'.$nowPlayingMovie->title.'“ läuft'" close="closeViewingDialog">
            <p class="-mt-2 mb-4 text-sm text-stone-400">Die Sichtung von heute ist eingetragen. Bewerten kannst du jetzt oder später im Tagebuch.</p>
            <x-viewing-form :companions="$this->companions" submit="saveViewing" cancel="closeViewingDialog" submit-label="Speichern" />
        </x-modal>
    @endif

    @if ($askRemoveFromWatchlist)
        <x-modal title="Von der Watchlist nehmen?" close="keepOnWatchlist">
            <p class="text-sm text-stone-400">Der Film steht noch auf deiner Watchlist.</p>
            <div class="mt-5 flex gap-2 sm:justify-end">
                <button type="button" wire:click="keepOnWatchlist" class="min-h-11 flex-1 rounded-lg px-4 py-2 text-sm text-stone-300 hover:text-stone-100 sm:flex-none">Drauflassen</button>
                <button type="button" wire:click="removeFromWatchlist" class="min-h-11 flex-1 rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-stone-950 transition hover:bg-amber-300 sm:flex-none">Entfernen</button>
            </div>
        </x-modal>
    @endif
</div>
