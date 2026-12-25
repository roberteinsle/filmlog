<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Zahlen für den Rückblick eines Jahres oder Monats. Grundlage sind die Sichtungen im Zeitraum
 * (Ortszeit); ein zweimal gesehener Film zählt bei Sichtungen, Stunden, Genres und Regie doppelt.
 */
class ReviewStats
{
    public readonly CarbonImmutable $start;

    public readonly CarbonImmutable $end;

    public function __construct(public readonly int $year, public readonly ?int $month = null)
    {
        $this->start = CarbonImmutable::create($year, $month ?? 1, 1, 0, 0, 0, config('app.timezone'));
        $this->end = $month === null ? $this->start->addYear() : $this->start->addMonth();
    }

    /**
     * Jahre mit Sichtungen, neuestes zuerst.
     *
     * @return list<int>
     */
    public static function years(): array
    {
        return DB::table('viewings')
            ->selectRaw('distinct extract(year from watched_at at time zone ?)::int as year', [config('app.timezone')])
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($year): int => (int) $year)
            ->all();
    }

    /**
     * @return array{viewings: int, movies: int, minutes: int, average_rating: ?float}
     */
    public function summary(): array
    {
        $row = $this->viewings()
            ->selectRaw('count(*) as viewings, count(distinct viewings.tmdb_id) as movies, coalesce(sum(movies.runtime), 0) as minutes, avg(viewings.rating) as average_rating')
            ->first();

        return [
            'viewings' => (int) $row->viewings,
            'movies' => (int) $row->movies,
            'minutes' => (int) $row->minutes,
            'average_rating' => $row->average_rating !== null ? round((float) $row->average_rating, 1) : null,
        ];
    }

    /**
     * Sichtungen je Monat des Jahres (1–12, auch leere Monate).
     *
     * @return array<int, int>
     */
    public function viewingsPerMonth(): array
    {
        $counts = DB::table('viewings')
            ->selectRaw('extract(month from watched_at at time zone ?)::int as month, count(*) as viewings', [config('app.timezone')])
            ->where('watched_at', '>=', self::instant($this->start->startOfYear()))
            ->where('watched_at', '<', self::instant($this->start->startOfYear()->addYear()))
            ->groupBy('month')
            ->pluck('viewings', 'month');

        return collect(range(1, 12))->mapWithKeys(fn (int $month): array => [$month => (int) ($counts[$month] ?? 0)])->all();
    }

    /**
     * @return Collection<int, array{name: string, viewings: int}>
     */
    public function topGenres(int $limit = 5): Collection
    {
        $genreNames = config('filmlog.genres');

        return $this->viewings()
            ->crossJoin(DB::raw('jsonb_array_elements_text(movies.genre_ids) as genre(id)'))
            ->selectRaw('genre.id::int as genre_id, count(*) as viewings')
            ->groupBy('genre_id')
            ->orderByDesc('viewings')
            ->orderBy('genre_id')
            ->limit($limit)
            ->get()
            ->map(fn (object $row): array => ['name' => $genreNames[(int) $row->genre_id] ?? "Genre {$row->genre_id}", 'viewings' => (int) $row->viewings]);
    }

    /**
     * Lieblingsregie: nach Anzahl der Sichtungen bzw. nach Ø Bewertung (ab $minRatings bewerteten Sichtungen).
     *
     * @return array{by_count: Collection<int, array{name: string, viewings: int, average_rating: ?float}>, by_rating: Collection<int, array{name: string, viewings: int, average_rating: ?float}>}
     */
    public function favoriteDirectors(int $limit = 5, int $minRatings = 2): array
    {
        $directors = fn (): Builder => $this->viewings()
            ->crossJoin(DB::raw('jsonb_array_elements(movies.directors) as director'))
            ->selectRaw("director->>'id' as director_id, max(director->>'name') as name, count(*) as viewings, avg(viewings.rating) as average_rating, count(viewings.rating) as ratings")
            ->groupBy('director_id');

        $toArray = fn (object $row): array => [
            'name' => (string) $row->name,
            'viewings' => (int) $row->viewings,
            'average_rating' => $row->average_rating !== null ? round((float) $row->average_rating, 1) : null,
        ];

        return [
            'by_count' => $directors()->orderByDesc('viewings')->orderByDesc('average_rating')->orderBy('name')->limit($limit)->get()->map($toArray),
            'by_rating' => $directors()->havingRaw('count(viewings.rating) >= ?', [$minRatings])
                ->orderByDesc('average_rating')->orderByDesc('viewings')->orderBy('name')->limit($limit)->get()->map($toArray),
        ];
    }

    /**
     * „Gegen den Strom“: größte Abweichung der eigenen (jüngsten) Bewertung von TMDB, nur bei genug TMDB-Stimmen.
     *
     * @return Collection<int, array{tmdb_id: int, title: string, year: ?int, rating: int, tmdb_rating: float, difference: float}>
     */
    public function againstTheGrain(int $limit = 5): Collection
    {
        return $this->viewings()
            ->whereNotNull('viewings.rating')
            ->whereNotNull('movies.vote_average')
            ->where('movies.vote_count', '>=', config('filmlog.tmdb_min_votes'))
            ->selectRaw('distinct on (viewings.tmdb_id) viewings.tmdb_id, movies.title, movies.year, viewings.rating, movies.vote_average')
            ->orderBy('viewings.tmdb_id')
            ->orderByDesc('viewings.watched_at')
            ->get()
            ->map(fn (object $row): array => [
                'tmdb_id' => (int) $row->tmdb_id,
                'title' => (string) $row->title,
                'year' => $row->year !== null ? (int) $row->year : null,
                'rating' => (int) $row->rating,
                'tmdb_rating' => (float) $row->vote_average,
                'difference' => round((int) $row->rating - (float) $row->vote_average, 1),
            ])
            ->sortByDesc(fn (array $movie): float => abs($movie['difference']))
            ->take($limit)
            ->values();
    }

    /**
     * Sichtungen je Wochentag (1 = Montag bis 7 = Sonntag, auch leere Tage).
     *
     * @return array<int, int>
     */
    public function viewingsPerWeekday(): array
    {
        $counts = $this->viewings()
            ->selectRaw('extract(isodow from viewings.watched_at at time zone ?)::int as weekday, count(*) as viewings', [config('app.timezone')])
            ->groupBy('weekday')
            ->pluck('viewings', 'weekday');

        return collect(range(1, 7))->mapWithKeys(fn (int $weekday): array => [$weekday => (int) ($counts[$weekday] ?? 0)])->all();
    }

    /**
     * Vergebene Bewertungen je Note (1–10, auch nicht vergebene).
     *
     * @return array<int, int>
     */
    public function ratingDistribution(): array
    {
        $counts = $this->viewings()
            ->whereNotNull('viewings.rating')
            ->selectRaw('viewings.rating, count(*) as viewings')
            ->groupBy('viewings.rating')
            ->pluck('viewings', 'rating');

        return collect(range(1, 10))->mapWithKeys(fn (int $rating): array => [$rating => (int) ($counts[$rating] ?? 0)])->all();
    }

    /**
     * Tage mit mindestens einer Sichtung und die längste Folge aufeinanderfolgender Tage (bei Gleichstand die früheste).
     *
     * @return array{active_days: int, streak_days: int, streak_start: ?CarbonImmutable, streak_end: ?CarbonImmutable}
     */
    public function activity(): array
    {
        $days = $this->viewings()
            ->selectRaw('distinct (viewings.watched_at at time zone ?)::date as day', [config('app.timezone')])
            ->orderBy('day')
            ->pluck('day')
            ->map(fn (string $day): CarbonImmutable => CarbonImmutable::parse($day, config('app.timezone')));

        $longest = $days
            ->chunkWhile(fn (CarbonImmutable $day, int $key, Collection $chunk): bool => $chunk->last()->addDay()->isSameDay($day))
            ->sortByDesc(fn (Collection $streak): int => $streak->count())
            ->first();

        return [
            'active_days' => $days->count(),
            'streak_days' => $longest?->count() ?? 0,
            'streak_start' => $longest?->first(),
            'streak_end' => $longest?->last(),
        ];
    }

    /**
     * Die erste Sichtung im Zeitraum.
     *
     * @return array{tmdb_id: int, title: string, watched_at: CarbonImmutable}|null
     */
    public function firstViewing(): ?array
    {
        $row = $this->viewings()
            ->select(['viewings.tmdb_id', 'movies.title', 'viewings.watched_at'])
            ->orderBy('viewings.watched_at')
            ->orderBy('viewings.id')
            ->first();

        return $row === null ? null : [
            'tmdb_id' => (int) $row->tmdb_id,
            'title' => (string) $row->title,
            'watched_at' => CarbonImmutable::parse($row->watched_at)->setTimezone(config('app.timezone')),
        ];
    }

    /**
     * Neu oder bekannt: Erstsichtungen (über das ganze Tagebuch gesehen), Wiedersehen, Filme mit
     * Erscheinungsjahr im gewählten Jahr und das Erscheinungsjahr des ältesten Films.
     *
     * @return array{first_viewings: int, rewatches: int, new_releases: int, oldest_year: ?int}
     */
    public function discoveries(): array
    {
        $row = $this->viewings()
            ->selectRaw(<<<'SQL'
                count(*) as viewings,
                count(distinct viewings.tmdb_id) filter (where not exists (
                    select 1 from viewings as earlier where earlier.tmdb_id = viewings.tmdb_id and earlier.watched_at < ?
                )) as first_viewings,
                count(distinct viewings.tmdb_id) filter (where movies.year = ?) as new_releases,
                min(movies.year) as oldest_year
                SQL, [self::instant($this->start), $this->year])
            ->first();

        return [
            'first_viewings' => (int) $row->first_viewings,
            'rewatches' => (int) $row->viewings - (int) $row->first_viewings,
            'new_releases' => (int) $row->new_releases,
            'oldest_year' => $row->oldest_year !== null ? (int) $row->oldest_year : null,
        ];
    }

    /**
     * Alle im Zeitraum gesehenen Filme, zuletzt gesehene zuerst; mit der jüngsten Bewertung im Zeitraum.
     *
     * @return Collection<int, array{tmdb_id: int, title: string, year: ?int, poster_path: ?string, viewings: int, rating: ?int, last_watched_at: CarbonImmutable}>
     */
    public function movies(): Collection
    {
        return $this->viewings()
            ->selectRaw('movies.tmdb_id, movies.title, movies.year, movies.poster_path, count(*) as viewings, max(viewings.watched_at) as last_watched_at, (array_agg(viewings.rating order by viewings.watched_at desc) filter (where viewings.rating is not null))[1] as rating')
            ->groupBy('movies.tmdb_id')
            ->orderByDesc('last_watched_at')
            ->orderBy('movies.tmdb_id')
            ->get()
            ->map(fn (object $row): array => [
                'tmdb_id' => (int) $row->tmdb_id,
                'title' => (string) $row->title,
                'year' => $row->year !== null ? (int) $row->year : null,
                'poster_path' => $row->poster_path,
                'viewings' => (int) $row->viewings,
                'rating' => $row->rating !== null ? (int) $row->rating : null,
                'last_watched_at' => CarbonImmutable::parse($row->last_watched_at)->setTimezone(config('app.timezone')),
            ]);
    }

    /**
     * Im Zeitraum gesehene Filme, die noch nie bewertet wurden, zuletzt gesehene zuerst.
     *
     * @return Collection<int, array{tmdb_id: int, title: string, poster_path: ?string}>
     */
    public function unratedMovies(): Collection
    {
        return $this->viewings()
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('viewings as rated')
                ->whereColumn('rated.tmdb_id', 'viewings.tmdb_id')
                ->whereNotNull('rated.rating'))
            ->select(['movies.tmdb_id', 'movies.title', 'movies.poster_path'])
            ->groupBy('movies.tmdb_id')
            ->orderByRaw('max(viewings.watched_at) desc')
            ->get()
            ->map(fn (object $row): array => [
                'tmdb_id' => (int) $row->tmdb_id,
                'title' => (string) $row->title,
                'poster_path' => $row->poster_path,
            ]);
    }

    private function viewings(): Builder
    {
        return DB::table('viewings')
            ->join('movies', 'movies.tmdb_id', '=', 'viewings.tmdb_id')
            ->where('viewings.watched_at', '>=', self::instant($this->start))
            ->where('viewings.watched_at', '<', self::instant($this->end));
    }

    /**
     * Zeitpunkt mit Offset, damit Postgres die Ortszeit nicht in der Zeitzone der Session (UTC) deutet.
     */
    private static function instant(CarbonImmutable $moment): string
    {
        return $moment->format('Y-m-d H:i:sP');
    }
}
