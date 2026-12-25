<?php

use App\Livewire\Review;
use App\Models\Movie;
use App\Models\Viewing;
use Livewire\Livewire;

beforeEach(function () {
    actingAsLoggedInUser();
    $this->travelTo(now('Europe/Berlin')->setDate(2026, 10, 26)->setTime(12, 0));
});

test('without viewings the review explains how to start', function () {
    $this->get(route('review'))->assertOk()->assertSee('Noch keine Sichtungen.');
});

test('the current year is shown by default with all sections', function () {
    $heat = Movie::factory()->create(['title' => 'Heat', 'runtime' => 170, 'genre_ids' => [80], 'directors' => [['id' => 638, 'name' => 'Michael Mann']], 'vote_average' => 7.9, 'vote_count' => 7000]);
    Viewing::factory()->for($heat)->create(['watched_at' => '2026-10-01 20:00', 'rating' => 10]);
    Viewing::factory()->for($heat)->create(['watched_at' => '2025-05-01 20:00', 'rating' => 8]);

    $this->get(route('review'))
        ->assertOk()
        ->assertSeeInOrder(['2026', '2025', 'Okt', '2026', 'Sichtungen', '1', 'Stunden', '2,8', 'Top-Genres', 'Krimi', 'Lieblingsregie', 'Michael Mann', 'Gegen den Strom', 'Heat', '+2,1', 'Gesehene Filme', 'Heat', '1. Okt', '10/10', 'Lücken in Filmreihen']);
});

test('a year and month can be chosen and are kept in the URL', function () {
    $movie = Movie::factory()->create(['runtime' => 100]);
    Viewing::factory()->for($movie)->create(['watched_at' => '2025-05-01 20:00']);
    Viewing::factory()->for($movie)->create(['watched_at' => '2025-06-01 20:00']);
    Viewing::factory()->for($movie)->create(['watched_at' => '2026-01-01 20:00']);

    $component = Livewire::withQueryParams(['jahr' => '2025'])->test(Review::class)->assertSee('Sichtungen');
    expect($component->instance()->stats->summary()['viewings'])->toBe(2);

    $component->call('chooseMonth', 6)->assertSet('month', '6')->assertSee('Juni 2025');
    expect($component->instance()->stats->summary()['viewings'])->toBe(1);

    $component->call('chooseMonth', 6)->assertSet('month', '');
    $component->call('chooseYear', 2026)->assertSet('year', '2026');
    expect($component->instance()->stats->summary()['viewings'])->toBe(1);
});

test('an unknown year in the URL falls back to the current one', function () {
    Viewing::factory()->for(Movie::factory()->create())->create(['watched_at' => '2026-03-01 20:00']);

    expect(Livewire::withQueryParams(['jahr' => '1800', 'monat' => '13'])->test(Review::class)->instance())
        ->selectedYear->toBe(2026)
        ->selectedMonth->toBeNull();
});

test('the year in review tells the year in scenes above the statistics', function () {
    $heat = Movie::factory()->create(['title' => 'Heat', 'year' => 1995, 'runtime' => 170]);
    $alien = Movie::factory()->create(['title' => 'Alien', 'year' => 1979, 'runtime' => 117]);
    Viewing::factory()->for($heat)->create(['watched_at' => '2024-05-01 20:00', 'rating' => 9]);
    Viewing::factory()->for($heat)->create(['watched_at' => '2026-01-02 20:00', 'rating' => 9]);
    Viewing::factory()->for($heat)->create(['watched_at' => '2026-01-03 20:00', 'rating' => 8]);
    Viewing::factory()->for($alien)->create(['watched_at' => '2026-03-06 20:00', 'rating' => null]);

    $this->get(route('review'))
        ->assertOk()
        ->assertSeeInOrder([
            'Tagebuch seit 2024', 'Dein 2026',
            'Januar war dein stärkster Monat.',
            'Szene 02', 'Freitag war dein Tag.', '2 Tage in Folge', '2. Januar',
            'Vor allem ein Jahr des Wiedersehens.',
            'Die Filme, zu denen du zurückgekehrt bist.', 'Heat', '2 Sichtungen', 'Noch nicht bewertet', 'Alien',
            'Szene 05', 'Deine Bewertungen lagen im Schnitt bei 8,5.',
            'Statistik 2026', 'Top-Genres', 'Gesehene Filme',
        ]);
});

test('ties are named instead of picking a winner', function () {
    $movie = Movie::factory()->create();
    Viewing::factory()->for($movie)->create(['watched_at' => '2026-01-02 20:00']);
    Viewing::factory()->for($movie)->create(['watched_at' => '2026-05-04 20:00']);

    $this->get(route('review'))
        ->assertSee('Januar und Mai waren deine stärksten Monate.')
        ->assertSee('Montag und Freitag waren deine Tage.')
        ->assertSee('Halb neu, halb vertraut.');
});

test('a year without ratings or rewatches skips the rating scene', function () {
    Viewing::factory()->for(Movie::factory()->create())->create(['watched_at' => '2026-01-02 20:00', 'rating' => null]);

    $this->get(route('review'))
        ->assertOk()
        ->assertSee('Die Filme, die dein Jahr geprägt haben.')
        ->assertDontSee('Deine Bewertungen lagen im Schnitt');
});

test('a chosen month shows only the statistics', function () {
    Viewing::factory()->for(Movie::factory()->create())->create(['watched_at' => '2026-01-02 20:00']);

    Livewire::test(Review::class)
        ->assertSee('Dein 2026')
        ->call('chooseMonth', 1)
        ->assertDontSee('Dein 2026')
        ->assertSee('Statistik Januar 2026');
});

test('the film list follows the chosen year and month', function () {
    foreach (['Mai-Film' => '2026-05-10 20:00', 'Juni-Film' => '2026-06-10 20:00', 'Vorjahresfilm' => '2025-06-10 20:00'] as $title => $watchedAt) {
        Viewing::factory()->for(Movie::factory()->create(['title' => $title]))->create(['watched_at' => $watchedAt]);
    }

    Livewire::test(Review::class)
        ->assertSeeInOrder(['Gesehene Filme 2026', '2 Filme'])
        ->assertSee(['Juni-Film', 'Mai-Film'])
        ->assertDontSee('Vorjahresfilm')
        ->call('chooseMonth', 5)
        ->assertSeeInOrder(['Gesehene Filme Mai 2026', '1 Film'])
        ->assertSee('Mai-Film')
        ->assertDontSee('Juni-Film');
});

test('a long film list is shown in steps', function () {
    $movies = Movie::factory()->count(26)->create();
    $movies->each(fn (Movie $movie, int $index) => Viewing::factory()->for($movie)->create(['watched_at' => now()->subDays($index), 'rating' => 5]));

    Livewire::test(Review::class)
        ->assertSee('Mehr anzeigen (2)')
        ->assertDontSeeHtml('wire:key="movie-'.$movies->last()->tmdb_id.'"')
        ->call('showMoreMovies')
        ->assertDontSee('Mehr anzeigen')
        ->assertSeeHtml('wire:key="movie-'.$movies->last()->tmdb_id.'"')
        ->call('chooseMonth', 10)
        ->assertSet('movieLimit', 24);
});
