@php
    $stats = $this->stats;
    $chipClass = 'inline-flex min-h-11 items-center rounded-full border px-3.5 py-1 text-sm transition sm:min-h-0';
    $formatRating = fn (?float $rating): string => $rating !== null ? number_format($rating, 1, ',', '') : '–';
@endphp

<div>
    <x-page-header title="Rückblick">Dein Filmjahr, die Statistik und alle Filme eines Jahres oder Monats.</x-page-header>

    @if ($stats === null)
        <x-placeholder>
            Noch keine Sichtungen.
            <a href="{{ route('search') }}" wire:navigate class="text-amber-300 underline-offset-2 hover:underline">Such einen Film</a>
            oder übernimm deinen Verlauf per <a href="{{ route('import') }}" wire:navigate class="text-amber-300 underline-offset-2 hover:underline">Trakt-Import</a>.
        </x-placeholder>
    @else
        @php
            $summary = $stats->summary();
            $movies = $stats->movies();
            $perMonth = $stats->viewingsPerMonth();
            $directors = $stats->favoriteDirectors();
            $genres = $stats->topGenres();
            $againstTheGrain = $stats->againstTheGrain();
            $periodLabel = $this->selectedMonth !== null ? $stats->start->translatedFormat('F Y') : (string) $stats->year;
        @endphp

        <nav class="space-y-3" aria-label="Zeitraum">
            <div class="flex flex-wrap gap-2">
                @foreach ($this->years as $yearOption)
                    <button type="button" wire:key="year-{{ $yearOption }}" wire:click="chooseYear({{ $yearOption }})" aria-pressed="{{ $yearOption === $this->selectedYear ? 'true' : 'false' }}"
                            @class([$chipClass, 'border-amber-400 bg-amber-400/15 text-amber-200' => $yearOption === $this->selectedYear, 'border-stone-700 text-stone-300 hover:border-stone-500' => $yearOption !== $this->selectedYear])>{{ $yearOption }}</button>
                @endforeach
            </div>
            <div class="grid grid-cols-6 gap-1.5 sm:grid-cols-12">
                @foreach ($perMonth as $monthNumber => $monthViewings)
                    <button type="button" wire:key="month-{{ $monthNumber }}" wire:click="chooseMonth({{ $monthNumber }})" @disabled($monthViewings === 0)
                            aria-pressed="{{ $monthNumber === $this->selectedMonth ? 'true' : 'false' }}"
                            @class([
                                'flex min-h-11 flex-col items-center rounded-lg border px-1 py-1.5 text-xs transition disabled:opacity-40',
                                'border-amber-400 bg-amber-400/15 text-amber-200' => $monthNumber === $this->selectedMonth,
                                'border-stone-800 text-stone-400 enabled:hover:border-stone-600' => $monthNumber !== $this->selectedMonth,
                            ])>
                        <span>{{ $stats->start->setMonth($monthNumber)->translatedFormat('M') }}</span>
                        <span class="font-semibold text-stone-200 tabular-nums">{{ $monthViewings }}</span>
                    </button>
                @endforeach
            </div>
        </nav>

        @if ($this->selectedMonth === null)
            <x-year-in-review wire:key="year-in-review-{{ $stats->year }}" :stats="$stats" :summary="$summary" :per-month="$perMonth" :movies="$movies" :since="min($this->years)" class="mt-6" />
        @endif

        <section id="statistik" class="mt-10 scroll-mt-20">
            <h2 class="mb-3 text-lg font-semibold tracking-tight">Statistik {{ $periodLabel }}</h2>
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([
                    'Sichtungen' => $summary['viewings'],
                    'Filme' => $summary['movies'],
                    'Stunden' => number_format($summary['minutes'] / 60, $summary['minutes'] < 600 ? 1 : 0, ',', '.'),
                    'Ø Bewertung' => $formatRating($summary['average_rating']),
                ] as $label => $value)
                    <div class="rounded-xl border border-stone-800 px-4 py-3">
                        <dt class="text-xs text-stone-500">{{ $label }}</dt>
                        <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        @if ($summary['viewings'] > 0)
            <div class="mt-8 grid gap-8 md:grid-cols-2">
                <section>
                    <h3 class="mb-2 text-sm font-medium tracking-wide text-stone-500 uppercase">Top-Genres</h3>
                    <ol class="space-y-1.5 text-sm">
                        @foreach ($genres as $genre)
                            <li class="flex items-baseline justify-between gap-3">
                                <span>{{ $genre['name'] }}</span>
                                <span class="text-stone-500 tabular-nums">{{ $genre['viewings'] }}×</span>
                            </li>
                        @endforeach
                    </ol>
                </section>

                <section>
                    <h3 class="mb-2 text-sm font-medium tracking-wide text-stone-500 uppercase">Lieblingsregie</h3>
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="mb-1 text-xs text-stone-500">am häufigsten</p>
                            <ol class="space-y-1.5">
                                @foreach ($directors['by_count'] as $director)
                                    <li class="flex items-baseline justify-between gap-2">
                                        <span class="truncate">{{ $director['name'] }}</span>
                                        <span class="shrink-0 text-stone-500 tabular-nums">{{ $director['viewings'] }}×</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                        <div>
                            <p class="mb-1 text-xs text-stone-500">am besten bewertet</p>
                            <ol class="space-y-1.5">
                                @forelse ($directors['by_rating'] as $director)
                                    <li class="flex items-baseline justify-between gap-2">
                                        <span class="truncate">{{ $director['name'] }}</span>
                                        <span class="shrink-0 text-amber-300 tabular-nums">Ø {{ $formatRating($director['average_rating']) }}</span>
                                    </li>
                                @empty
                                    <li class="text-xs text-stone-500">ab 2 bewerteten Filmen</li>
                                @endforelse
                            </ol>
                        </div>
                    </div>
                </section>
            </div>

            <section class="mt-8">
                <h3 class="mb-1 text-sm font-medium tracking-wide text-stone-500 uppercase">Gegen den Strom</h3>
                <p class="mb-3 text-xs text-stone-500">Wo deine Bewertung am weitesten von TMDB abweicht (nur Filme ab {{ config('filmlog.tmdb_min_votes') }} TMDB-Stimmen).</p>
                @if ($againstTheGrain->isEmpty())
                    <p class="text-sm text-stone-500">Keine bewerteten Filme in diesem Zeitraum.</p>
                @else
                    <ol class="divide-y divide-stone-800/70">
                        @foreach ($againstTheGrain as $movie)
                            <li wire:key="grain-{{ $movie['tmdb_id'] }}" class="flex items-center gap-3 py-2 text-sm">
                                <a href="{{ route('movie', $movie['tmdb_id']) }}" wire:navigate class="min-w-0 flex-1 truncate hover:text-amber-300">
                                    {{ $movie['title'] }} @if ($movie['year'])<span class="text-stone-500">({{ $movie['year'] }})</span>@endif
                                </a>
                                <span class="shrink-0 text-stone-400 tabular-nums">ich {{ $movie['rating'] }} · TMDB {{ number_format($movie['tmdb_rating'], 1, ',', '') }}</span>
                                <span @class(['w-14 shrink-0 text-right font-semibold tabular-nums', 'text-emerald-400' => $movie['difference'] > 0, 'text-red-400' => $movie['difference'] <= 0])>
                                    {{ ($movie['difference'] > 0 ? '+' : '').number_format($movie['difference'], 1, ',', '') }}
                                </span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endif

        <section class="mt-10">
            <h2 class="mb-1 text-lg font-semibold tracking-tight">Gesehene Filme {{ $periodLabel }}</h2>
            <p class="mb-3 text-sm text-stone-400">{{ $movies->count() }} {{ $movies->count() === 1 ? 'Film' : 'Filme' }}, zuletzt gesehene zuerst.</p>
            @if ($movies->isEmpty())
                <p class="text-sm text-stone-500">In diesem Zeitraum hast du keinen Film gesehen.</p>
            @else
                <ul class="grid grid-cols-3 gap-x-3 gap-y-5 sm:grid-cols-5 md:grid-cols-6">
                    @foreach ($movies->take($movieLimit) as $movie)
                        <li wire:key="movie-{{ $movie['tmdb_id'] }}" class="min-w-0">
                            <a href="{{ route('movie', $movie['tmdb_id']) }}" wire:navigate class="group block">
                                <x-poster :path="$movie['poster_path']" :alt="$movie['title']" class="w-full" />
                                <span class="mt-1.5 line-clamp-2 text-sm group-hover:text-amber-300">{{ $movie['title'] }}</span>
                                <span class="mt-0.5 block text-xs text-stone-400">{{ $movie['last_watched_at']->translatedFormat('j. M') }}@if ($movie['rating']) · {{ $movie['rating'] }}/10 @endif @if ($movie['viewings'] > 1) · {{ $movie['viewings'] }}× @endif</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if ($movies->count() > $movieLimit)
                    <button type="button" wire:click="showMoreMovies" wire:loading.attr="disabled"
                            class="mt-5 min-h-11 w-full rounded-lg border border-stone-700 px-4 text-sm text-stone-300 transition hover:border-stone-500 disabled:opacity-60">
                        <span wire:loading.remove wire:target="showMoreMovies">Mehr anzeigen ({{ $movies->count() - $movieLimit }})</span>
                        <span wire:loading wire:target="showMoreMovies">Wird geladen …</span>
                    </button>
                @endif
            @endif
        </section>

        <p class="mt-10 border-t border-stone-800 pt-3 text-sm">
            <a href="{{ route('gaps') }}" wire:navigate class="inline-flex min-h-11 items-center text-amber-300 underline-offset-4 hover:underline">Lücken in Filmreihen: Welche Teile fehlen dir noch?</a>
        </p>
    @endif
</div>
