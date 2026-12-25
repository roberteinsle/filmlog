<?php

use App\Jobs\RefreshCollection;
use App\Livewire\Gaps;
use App\Models\Movie;
use App\Models\MovieCollection;
use App\Models\Viewing;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    actingAsLoggedInUser();
    $this->travelTo(now('Europe/Berlin')->setDate(2026, 10, 26)->setTime(12, 0));
});

test('without unfinished collections the page says so', function () {
    $this->get(route('gaps'))->assertOk()->assertSee('Keine Lücken gefunden.');
});

test('gaps are listed with the missing parts', function () {
    MovieCollection::factory()->create(['id' => 2344, 'name' => 'Matrix – Filmreihe', 'parts' => [
        ['id' => 603, 'title' => 'Matrix', 'release_date' => '1999-03-30', 'poster_path' => null],
        ['id' => 604, 'title' => 'Matrix Reloaded', 'release_date' => '2003-05-15', 'poster_path' => null],
    ]]);
    Viewing::factory()->for(Movie::factory()->create(['tmdb_id' => 603, 'collection_id' => 2344]))->create(['watched_at' => '2026-01-01 20:00']);

    $this->get(route('gaps'))
        ->assertSeeInOrder(['Lücken', 'Matrix – Filmreihe', '1 von 2 gesehen', 'Matrix Reloaded', '2003'])
        ->assertSee(route('movie', 604));
});

test('collections that are not loaded yet can be loaded right away', function () {
    Queue::fake();
    Viewing::factory()->for(Movie::factory()->create(['collection_id' => 2344]))->create(['watched_at' => '2026-01-01 20:00']);

    Livewire::test(Gaps::class)
        ->assertSee('1 Filmreihe ist noch nicht geladen')
        ->call('loadCollections')
        ->assertSee('Filmreihen werden geladen')
        ->assertSeeHtml('wire:poll.5s');

    Queue::assertPushed(RefreshCollection::class, fn (RefreshCollection $job): bool => $job->collectionId === 2344);
});
