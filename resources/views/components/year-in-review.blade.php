@props(['stats', 'summary', 'perMonth', 'movies', 'since'])

{{-- Jahresrückblick in Szenen; $stats ist ein App\Services\ReviewStats für ein ganzes Jahr. --}}
@php
    $activity = $stats->activity();
    $firstViewing = $stats->firstViewing();
    $perWeekday = $stats->viewingsPerWeekday();
    $discoveries = $stats->discoveries();
    // Meistgesehene zuerst, dann nach Bewertung, dann zuletzt gesehen
    $topMovies = $movies->sortBy([['viewings', 'desc'], ['rating', 'desc'], ['last_watched_at', 'desc']])->take(5)->values();
    $unrated = $stats->unratedMovies();
    $ratings = $stats->ratingDistribution();
    $ratedViewings = array_sum($ratings);

    // Bei Gleichstand bis zu zwei nennen; darüber sticht nichts heraus.
    $peaks = fn (array $counts): array => array_keys($counts, max($counts), true);
    $monthName = fn (int $month, string $format = 'F'): string => $stats->start->setMonth($month)->translatedFormat($format);
    $weekdayName = fn (int $weekday, string $format = 'l'): string => $stats->start->startOfWeek()->addDays($weekday - 1)->translatedFormat($format);

    $peakMonths = array_map($monthName, $peaks($perMonth));
    $monthTitle = match (count($peakMonths)) {
        1 => "{$peakMonths[0]} war dein stärkster Monat.",
        2 => "{$peakMonths[0]} und {$peakMonths[1]} waren deine stärksten Monate.",
        default => 'Dein Jahr, Monat für Monat.',
    };
    $peakWeekdays = array_map($weekdayName, $peaks($perWeekday));
    $weekdayTitle = match (count($peakWeekdays)) {
        1 => "{$peakWeekdays[0]} war dein Tag.",
        2 => "{$peakWeekdays[0]} und {$peakWeekdays[1]} waren deine Tage.",
        default => 'Kein Wochentag stach heraus.',
    };
    $discoveryTitle = match ($discoveries['first_viewings'] <=> $discoveries['rewatches']) {
        1 => 'Vor allem ein Jahr der Entdeckungen.',
        0 => 'Halb neu, halb vertraut.',
        -1 => 'Vor allem ein Jahr des Wiedersehens.',
    };
    $hasRewatchedMovie = ($topMovies->first()['viewings'] ?? 0) > 1;
    $hours = number_format($summary['minutes'] / 60, $summary['minutes'] < 600 ? 1 : 0, ',', '.');
    $unratedLimit = 6;
@endphp

<article {{ $attributes->class('overflow-hidden rounded-2xl border border-stone-800 bg-stone-900/40') }} aria-labelledby="year-in-review-title">
    <div class="flex flex-col items-center gap-8 bg-radial-[at_0%_0%] from-amber-400/15 to-transparent to-70% px-5 py-10 sm:px-10 md:flex-row md:gap-14 md:py-14">
        {{-- Eintrittskarte, rein dekorativ --}}
        <div class="w-60 shrink-0 rounded-2xl border border-amber-400/30 bg-stone-950" aria-hidden="true">
            <div class="px-5 pt-5 pb-6">
                <p class="text-[10px] tracking-widest text-stone-400 uppercase">Filmlog · Jahresrückblick</p>
                <div class="mt-6 flex justify-center">
                    @foreach ($topMovies->take(3) as $movie)
                        <x-poster :path="$movie['poster_path']" :alt="$movie['title']" size="w154"
                                  @class(['w-20 shadow-lg shadow-black/60', '-mr-5 -rotate-6' => $loop->first && $loop->count > 1, 'relative z-10' => $loop->index === 1, '-ml-5 rotate-6' => $loop->index === 2]) />
                    @endforeach
                </div>
            </div>
            <div class="relative border-t border-dashed border-stone-700 px-5 pt-4 pb-5">
                <span class="absolute -top-2.5 -left-2.5 size-5 rounded-full border-r border-amber-400/30 bg-stone-900"></span>
                <span class="absolute -top-2.5 -right-2.5 size-5 rounded-full border-l border-amber-400/30 bg-stone-900"></span>
                <p class="text-5xl font-semibold tracking-tight text-amber-400 tabular-nums">{{ $stats->year }}</p>
                <p class="mt-1 text-[10px] tracking-widest text-stone-400 uppercase">Tagebuch seit {{ $since }}</p>
            </div>
        </div>

        <div class="w-full min-w-0 text-center md:text-left">
            <p class="text-xs font-medium tracking-widest text-stone-400 uppercase">Jahresrückblick</p>
            <h2 id="year-in-review-title" class="mt-2 text-4xl font-semibold tracking-tight sm:text-6xl">Dein {{ $stats->year }}</h2>
            <p class="mt-3 text-stone-300">Dein Filmjahr, Sichtung für Sichtung.</p>
            <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-4">
                @foreach ([
                    [$summary['viewings'], $summary['viewings'] === 1 ? 'Sichtung' : 'Sichtungen'],
                    [$summary['movies'], $summary['movies'] === 1 ? 'Film' : 'Filme'],
                    [$activity['active_days'], $activity['active_days'] === 1 ? 'Filmtag' : 'Filmtage'],
                    [$hours, $hours === '1,0' ? 'Stunde' : 'Stunden'],
                ] as [$value, $label])
                    <div class="flex flex-col-reverse">
                        <dt class="text-xs text-stone-400">{{ $label }}</dt>
                        <dd class="text-4xl font-semibold tracking-tight text-amber-400 tabular-nums">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            <a href="#statistik" class="mt-6 inline-flex min-h-11 items-center text-sm text-amber-300 underline-offset-4 hover:underline">Direkt zur Statistik</a>
        </div>
    </div>

    <x-review-scene :number="1" topic="Monat für Monat" :title="$monthTitle">
        <x-review-chart label="Sichtungen pro Monat" :bars="collect($perMonth)->mapWithKeys(fn (int $count, int $month): array => [$monthName($month, 'M') => $count])->all()" />
    </x-review-scene>

    <x-review-scene :number="2" topic="Dein Rhythmus" :title="$weekdayTitle">
        <div class="grid gap-8 md:grid-cols-[3fr_2fr] md:items-end">
            <x-review-chart label="Sichtungen nach Wochentag" :bars="collect($perWeekday)->mapWithKeys(fn (int $count, int $weekday): array => [rtrim($weekdayName($weekday, 'D'), '.') => $count])->all()" />
            <dl class="grid grid-cols-2 gap-5">
                @if ($activity['streak_days'] > 1)
                    <div class="border-t border-stone-700 pt-3">
                        <dt class="text-xs text-stone-400">Längste Serie</dt>
                        <dd class="mt-1 text-xl font-semibold">{{ $activity['streak_days'] }} Tage in Folge</dd>
                        <dd class="mt-1 text-xs text-stone-400">{{ $activity['streak_start']->translatedFormat('j. M') }} – {{ $activity['streak_end']->translatedFormat('j. M') }}</dd>
                    </div>
                @endif
                <div class="border-t border-stone-700 pt-3">
                    <dt class="text-xs text-stone-400">Erste Sichtung des Jahres</dt>
                    <dd class="mt-1 text-xl font-semibold">{{ $firstViewing['watched_at']->translatedFormat('j. F') }}</dd>
                    <dd class="mt-1 text-xs text-stone-400"><a href="{{ route('movie', $firstViewing['tmdb_id']) }}" wire:navigate class="hover:text-amber-300">{{ $firstViewing['title'] }}</a></dd>
                </div>
            </dl>
        </div>
    </x-review-scene>

    <x-review-scene :number="3" topic="Neu und bekannt" :title="$discoveryTitle">
        <dl class="grid grid-cols-2 gap-5 sm:grid-cols-4">
            @foreach ([
                'Zum ersten Mal gesehen' => $discoveries['first_viewings'],
                'Wiedersehen' => $discoveries['rewatches'],
                "Filme aus {$stats->year}" => $discoveries['new_releases'],
                'Ältester Film von' => $discoveries['oldest_year'] ?? '–',
            ] as $label => $value)
                <div class="border-t border-stone-700 pt-3">
                    <dt class="text-xs text-stone-400">{{ $label }}</dt>
                    <dd class="mt-1 text-3xl font-semibold tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </x-review-scene>

    <x-review-scene :number="4" :topic="$hasRewatchedMovie ? 'Am meisten gesehen' : 'Deine Filme'" :title="$hasRewatchedMovie ? 'Die Filme, zu denen du zurückgekehrt bist.' : 'Die Filme, die dein Jahr geprägt haben.'">
        <ol class="grid grid-cols-3 gap-3 sm:grid-cols-5 sm:gap-4">
            @foreach ($topMovies as $movie)
                <li wire:key="top-{{ $movie['tmdb_id'] }}" class="min-w-0">
                    <a href="{{ route('movie', $movie['tmdb_id']) }}" wire:navigate class="group block">
                        <x-poster :path="$movie['poster_path']" :alt="$movie['title']" class="w-full" />
                        <span class="mt-2 line-clamp-2 text-sm font-medium group-hover:text-amber-300">{{ $movie['title'] }}</span>
                        <span class="mt-0.5 block text-xs text-stone-400">{{ $movie['viewings'] }} {{ $movie['viewings'] === 1 ? 'Sichtung' : 'Sichtungen' }}@if ($movie['rating']) · {{ $movie['rating'] }}/10 @endif</span>
                    </a>
                </li>
            @endforeach
        </ol>

        @if ($unrated->isNotEmpty())
            <h4 class="mt-10 font-semibold">Noch nicht bewertet</h4>
            <p class="mt-1 text-sm text-stone-400">Gesehen, aber ohne Note. Tippe auf einen Film, um die Bewertung nachzutragen.</p>
            <ul class="mt-3 grid gap-x-6 sm:grid-cols-2">
                @foreach ($unrated->take($unratedLimit) as $movie)
                    <li wire:key="unrated-{{ $movie['tmdb_id'] }}" class="min-w-0">
                        <a href="{{ route('movie', $movie['tmdb_id']) }}" wire:navigate class="group flex items-center gap-3 py-2">
                            <x-poster :path="$movie['poster_path']" :alt="$movie['title']" size="w154" class="w-9 shrink-0" />
                            <span class="min-w-0 flex-1 truncate text-sm group-hover:text-amber-300">{{ $movie['title'] }}</span>
                            <span class="shrink-0 text-sm text-amber-300">Bewerten</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            @if ($unrated->count() > $unratedLimit)
                <p class="mt-2 text-sm text-stone-400">und {{ $unrated->count() - $unratedLimit }} weitere</p>
            @endif
        @endif
    </x-review-scene>

    @if ($ratedViewings > 0)
        <x-review-scene :number="5" topic="Bewertungen" :title="'Deine Bewertungen lagen im Schnitt bei '.number_format($summary['average_rating'], 1, ',', '').'.'">
            <div class="grid gap-8 md:grid-cols-[3fr_2fr] md:items-end">
                <x-review-chart label="Vergebene Bewertungen" :bars="$ratings" :unit="['Bewertung', 'Bewertungen']" />
                <dl>
                    <div class="border-t border-stone-700 pt-3">
                        <dt class="text-xs text-stone-400">Bewertete Sichtungen</dt>
                        <dd class="mt-1 text-3xl font-semibold tabular-nums">{{ $ratedViewings }} <span class="text-base font-normal text-stone-400">von {{ $summary['viewings'] }}</span></dd>
                    </div>
                </dl>
            </div>
        </x-review-scene>
    @endif
</article>
