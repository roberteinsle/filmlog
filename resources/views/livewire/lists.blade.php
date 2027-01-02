<div>
    <x-page-header title="Listen">Watchlist und eigene Listen, sortierbar und filterbar.</x-page-header>

    @php($watchlist = $this->lists->firstWhere('is_watchlist', true))
    @php($ownLists = $this->lists->where('is_watchlist', false))

    <div class="max-w-2xl space-y-6">
        <div class="rounded-xl border border-amber-400/30 bg-amber-400/5 px-4 py-3">
            <x-list-card :list="$watchlist" />
        </div>

        <section>
            <h2 class="mb-2 text-sm font-medium tracking-wide text-stone-500 uppercase">Eigene Listen</h2>

            @if ($ownLists->isEmpty())
                <p class="mb-4 text-sm text-stone-500">Noch keine eigenen Listen, z. B. „Weihnachtsfilme“ oder „Klassiker nachholen“.</p>
            @else
                <ul wire:sort="moveList" class="mb-4 divide-y divide-stone-800 rounded-xl border border-stone-800">
                    @foreach ($ownLists as $list)
                        <li wire:key="list-{{ $list->id }}" wire:sort:item="{{ $list->id }}" class="flex flex-wrap items-center gap-x-3 bg-stone-950 px-3 py-3 first:rounded-t-xl last:rounded-b-xl">
                            <button type="button" wire:sort:handle class="-mx-2 flex h-11 w-9 shrink-0 cursor-grab touch-none items-center justify-center text-stone-500 hover:text-stone-300 active:cursor-grabbing" aria-label="{{ $list->name }} verschieben">
                                <svg class="size-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.5" /><circle cx="15" cy="6" r="1.5" /><circle cx="9" cy="12" r="1.5" /><circle cx="15" cy="12" r="1.5" /><circle cx="9" cy="18" r="1.5" /><circle cx="15" cy="18" r="1.5" /></svg>
                            </button>

                            @if ($editingId === $list->id)
                                <form wire:submit="saveList" wire:sort:ignore class="flex min-w-0 flex-1 flex-wrap items-end gap-2">
                                    <div class="min-w-40 flex-1">
                                        <label for="edit-list-name" class="mb-1.5 block text-sm font-medium text-stone-300">Name der Liste</label>
                                        <input id="edit-list-name" type="text" wire:model="editName" maxlength="50" required
                                               class="min-h-11 w-full rounded-lg border border-stone-700 bg-stone-900 px-3 py-1.5 text-base outline-none focus:border-amber-400 sm:text-sm">
                                    </div>
                                    <button type="submit" class="min-h-11 rounded-lg bg-amber-400 px-3 py-1.5 text-sm font-semibold text-stone-950 hover:bg-amber-300"><x-loading-label target="saveList" busy="Wird gespeichert …">Speichern</x-loading-label></button>
                                    <button type="button" wire:click="cancelEditing" class="min-h-11 px-2 py-1.5 text-sm text-stone-400 hover:text-stone-100">Abbrechen</button>
                                    @error('editName') <p class="w-full text-sm text-red-400">{{ $message }}</p> @enderror
                                </form>
                            @else
                                <x-list-card :list="$list" />
                                <div class="-mb-2 flex w-full justify-end text-sm sm:-my-2 sm:w-auto sm:shrink-0" wire:sort:ignore>
                                    <button type="button" wire:click="startEditing({{ $list->id }})" class="min-h-11 pl-4 text-stone-400 hover:text-stone-200">Umbenennen</button>
                                    <button type="button" wire:click="deleteList({{ $list->id }})"
                                            wire:confirm="Liste „{{ $list->name }}“ löschen? Die Filme selbst und ihre Sichtungen bleiben erhalten."
                                            class="min-h-11 pl-4 text-red-400/90 hover:text-red-300">Löschen</button>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <form wire:submit="createList" class="flex flex-wrap items-end gap-2">
                <div class="min-w-0 flex-1">
                    <label for="new-list-name" class="mb-1.5 block text-sm font-medium text-stone-300">Neue Liste</label>
                    <input id="new-list-name" type="text" wire:model="name" maxlength="50" placeholder="z. B. Klassiker nachholen"
                           class="min-h-11 w-full rounded-lg border border-stone-700 bg-stone-900 px-3 py-2 text-base outline-none placeholder:text-stone-500 focus:border-amber-400 sm:text-sm">
                </div>
                <button type="submit" class="min-h-11 rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-stone-950 hover:bg-amber-300"><x-loading-label target="createList" busy="Wird angelegt …">Anlegen</x-loading-label></button>
                @error('name') <p class="w-full text-sm text-red-400">{{ $message }}</p> @enderror
            </form>
        </section>
    </div>
</div>
