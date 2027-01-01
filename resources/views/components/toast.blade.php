{{-- Kurze Erfolgsmeldung, die von selbst verschwindet. Komponenten lösen sie mit dem Event „notify“ aus:
     $this->dispatch('notify', message: 'Sichtung gespeichert.'). Fehler gehören nicht hierher, sondern an ihr Feld. --}}
@persist('toast')
    <div x-data="{ message: '', visible: false, timer: null }"
         x-on:notify.window="message = $event.detail.message; visible = true; clearTimeout(timer); timer = setTimeout(() => visible = false, 4000)"
         class="pointer-events-none fixed inset-x-0 top-[calc(0.375rem+env(safe-area-inset-top))] z-40 flex justify-center px-4 md:top-16" role="status" aria-live="polite">
        <p x-show="visible" x-cloak x-transition.opacity
           class="flex max-w-md min-w-0 items-center gap-2.5 rounded-xl border border-emerald-500/40 bg-stone-900 px-4 py-2.5 text-sm font-medium text-stone-100 shadow-2xl shadow-black/60">
            <svg class="size-5 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7" /></svg>
            <span x-text="message" class="min-w-0 wrap-anywhere"></span>
        </p>
    </div>
@endpersist
