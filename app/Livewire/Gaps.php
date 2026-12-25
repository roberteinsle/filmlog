<?php

namespace App\Livewire;

use App\Console\Commands\RefreshCollections;
use App\Services\CollectionGaps;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * „Lücken“: angefangene Filmreihen mit den noch nicht gesehenen Teilen, unabhängig vom Jahr des Rückblicks.
 */
#[Title('Lücken')]
class Gaps extends Component
{
    public bool $collectionsRequested = false;

    /**
     * Filmreihen sofort laden statt erst in der Nacht (z. B. nach dem Trakt-Import).
     */
    public function loadCollections(): void
    {
        RefreshCollections::queueStale();
        $this->collectionsRequested = true;
    }

    public function render(CollectionGaps $collectionGaps): View
    {
        $pendingCollections = $collectionGaps->pendingCollections();

        return view('livewire.gaps', [
            'gaps' => $collectionGaps->all(),
            'pendingCollections' => $pendingCollections,
            'isLoadingCollections' => $this->collectionsRequested && $pendingCollections > 0,
        ]);
    }
}
