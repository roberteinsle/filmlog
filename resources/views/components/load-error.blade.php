{{-- Externer Dienst nicht erreichbar: Meldung mit Knopf, der die Komponente neu rendert und damit neu lädt. --}}
<x-placeholder>
    <p role="alert">{{ $slot }}</p>
    <button type="button" wire:click="$refresh" wire:loading.attr="disabled" wire:target="$refresh"
            class="mt-4 min-h-11 rounded-lg border border-stone-700 px-4 py-2 text-sm font-medium text-stone-200 transition hover:border-stone-500">
        <x-loading-label target="$refresh" busy="Wird geladen …">Noch einmal versuchen</x-loading-label>
    </button>
</x-placeholder>
