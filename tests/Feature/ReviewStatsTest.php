<?php

use App\Models\Movie;
use App\Models\Viewing;
use App\Services\ReviewStats;

beforeEach(function () {
    $this->heat = Movie::factory()->create(['title' => 'Heat', 'year' => 1995, 'runtime' => 170, 'genre_ids' => [28, 80], 'directors' => [['id' => 638, 'name' => 'Michael Mann']], 'vote_average' => 7.9, 'vote_count' => 7000]);
    $this->collateral = Movie::factory()->create(['title' => 'Collateral', 'year' => 2004, 'runtime' => 120, 'genre_ids' => [80, 53], 'directors' => [['id' => 638, 'name' => 'Michael Mann']], 'vote_average' => 7.5, 'vote_count' => 6000]);
    $this->alien = Movie::factory()->create(['title' => 'Alien', 'year' => 1979, 'runtime' => 117, 'genre_ids' => [27, 878], 'directors' => [['id' => 578, 'name' => 'Ridley Scott']], 'vote_average' => 8.2, 'vote_count' => 15000]);
    $this->niche = Movie::factory()->create(['title' => 'Nische', 'runtime' => 90, 'genre_ids' => [18], 'directors' => [], 'vote_average' => 2.0, 'vote_count' => 30]);

    Viewing::factory()->for($this->heat)->create(['watched_at' => '2026-03-05 20:00', 'rating' => 9]);
    Viewing::factory()->for($this->heat)->create(['watched_at' => '2026-10-01 20:00', 'rating' => 10]);
    Viewing::factory()->for($this->collateral)->create(['watched_at' => '2026-10-10 20:00', 'rating' => 6]);
    Viewing::factory()->for($this->alien)->create(['watched_at' => '2026-10-20 20:00', 'rating' => null]);
    Viewing::factory()->for($this->niche)->create(['watched_at' => '2026-10-21 20:00', 'rating' => 10]);
    Viewing::factory()->for($this->alien)->create(['watched_at' => '2025-12-31 20:00', 'rating' => 8]);
});

test('the years with viewings are listed newest first', function () {
    expect(ReviewStats::years())->toBe([2026, 2025]);
});

test('the summary counts viewings, movies, minutes and the average rating', function () {
    expect((new ReviewStats(2026))->summary())->toBe(['viewings' => 5, 'movies' => 4, 'minutes' => 667, 'average_rating' => 8.8])
        ->and((new ReviewStats(2026, 10))->summary())->toBe(['viewings' => 4, 'movies' => 4, 'minutes' => 497, 'average_rating' => 8.7]);
});

test('periods follow the local time zone', function () {
    Viewing::factory()->for($this->alien)->create(['watched_at' => '2026-10-31 23:30:00+00:00']);

    expect((new ReviewStats(2026, 10))->summary()['viewings'])->toBe(4)
        ->and((new ReviewStats(2026, 11))->summary()['viewings'])->toBe(1);
});

test('viewings are counted per month', function () {
    expect((new ReviewStats(2026))->viewingsPerMonth())->toBe([1 => 0, 2 => 0, 3 => 1, 4 => 0, 5 => 0, 6 => 0, 7 => 0, 8 => 0, 9 => 0, 10 => 4, 11 => 0, 12 => 0]);
});

test('top genres are counted per viewing', function () {
    expect((new ReviewStats(2026))->topGenres(3)->all())->toBe([
        ['name' => 'Krimi', 'viewings' => 3],
        ['name' => 'Action', 'viewings' => 2],
        ['name' => 'Drama', 'viewings' => 1],
    ]);
});

test('favorite directors by count and by average rating', function () {
    $directors = (new ReviewStats(2026))->favoriteDirectors();

    expect($directors['by_count']->all())->toBe([
        ['name' => 'Michael Mann', 'viewings' => 3, 'average_rating' => 8.3],
        ['name' => 'Ridley Scott', 'viewings' => 1, 'average_rating' => null],
    ])->and($directors['by_rating']->pluck('name')->all())->toBe(['Michael Mann']);
});

test('against the grain uses the latest own rating and only well-known movies', function () {
    expect((new ReviewStats(2026))->againstTheGrain()->all())->toBe([
        ['tmdb_id' => $this->heat->tmdb_id, 'title' => 'Heat', 'year' => 1995, 'rating' => 10, 'tmdb_rating' => 7.9, 'difference' => 2.1],
        ['tmdb_id' => $this->collateral->tmdb_id, 'title' => 'Collateral', 'year' => 2004, 'rating' => 6, 'tmdb_rating' => 7.5, 'difference' => -1.5],
    ]);
});

test('viewings are counted per weekday in the local time zone', function () {
    Viewing::factory()->for($this->alien)->create(['watched_at' => '2026-10-25 23:30:00+00:00']);

    expect((new ReviewStats(2026))->viewingsPerWeekday())->toBe([1 => 1, 2 => 1, 3 => 1, 4 => 2, 5 => 0, 6 => 1, 7 => 0]);
});

test('the rating distribution covers every rating from 1 to 10', function () {
    expect((new ReviewStats(2026))->ratingDistribution())->toBe([1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 1, 7 => 0, 8 => 0, 9 => 1, 10 => 2]);
});

test('activity counts days once and finds the longest streak within the period', function () {
    Viewing::factory()->for($this->alien)->create(['watched_at' => '2026-10-21 22:30', 'rating' => null]);
    Viewing::factory()->for($this->alien)->create(['watched_at' => '2026-01-01 20:00', 'rating' => null]);

    $activity = (new ReviewStats(2026))->activity();

    expect($activity['active_days'])->toBe(6)
        ->and($activity['streak_days'])->toBe(2)
        ->and($activity['streak_start']->toDateString())->toBe('2026-10-20')
        ->and($activity['streak_end']->toDateString())->toBe('2026-10-21');
});

test('a period without viewings has no activity and no first viewing', function () {
    expect((new ReviewStats(2020))->activity())->toBe(['active_days' => 0, 'streak_days' => 0, 'streak_start' => null, 'streak_end' => null])
        ->and((new ReviewStats(2020))->firstViewing())->toBeNull();
});

test('the first viewing of the year is found', function () {
    $first = (new ReviewStats(2026))->firstViewing();

    expect($first['title'])->toBe('Heat')
        ->and($first['watched_at']->format('Y-m-d H:i'))->toBe('2026-03-05 20:00');
});

test('discoveries separate first viewings from rewatches across the whole diary', function () {
    $this->niche->update(['year' => 2026]);

    expect((new ReviewStats(2026))->discoveries())->toBe(['first_viewings' => 3, 'rewatches' => 2, 'new_releases' => 1, 'oldest_year' => 1979]);
});

test('movies are listed once, last seen first, with the latest rating of the period', function () {
    $format = fn (array $movie): array => [$movie['title'], $movie['viewings'], $movie['rating'], $movie['last_watched_at']->format('Y-m-d H:i')];

    expect((new ReviewStats(2026))->movies()->map($format)->all())->toBe([
        ['Nische', 1, 10, '2026-10-21 20:00'],
        ['Alien', 1, null, '2026-10-20 20:00'],
        ['Collateral', 1, 6, '2026-10-10 20:00'],
        ['Heat', 2, 10, '2026-10-01 20:00'],
    ])->and((new ReviewStats(2026, 3))->movies()->map($format)->all())->toBe([['Heat', 1, 9, '2026-03-05 20:00']]);
});

test('unrated movies leave out films that were rated at another time', function () {
    $unrated = Movie::factory()->create(['title' => 'Ohne Note']);
    Viewing::factory()->for($unrated)->create(['watched_at' => '2026-05-01 20:00', 'rating' => null]);

    expect((new ReviewStats(2026))->unratedMovies()->pluck('title')->all())->toBe(['Ohne Note']);
});
