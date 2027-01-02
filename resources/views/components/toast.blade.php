{{-- Kurze Erfolgsmeldung, die von selbst verschwindet. Komponenten lösen sie mit dem Event „notify“ aus:
     $this->dispatch('notify', message: 'Sichtung gespeichert.'). Fehler gehören an ihr Feld. Einzige Ausnahme
     sind Verbindungsfehler: Die meldet app.js mit isError, weil dann keine Komponente antworten kann. --}}
@persist('toast')
    <div x-data="{ message: '', isError: false, visible: false, timer: null }"
         x-on:notify.window="message = $event.detail.message; isError = $event.detail.isError ?? false; visible = true; clearTimeout(timer); timer = setTimeout(() => visible = false, isError ? 8000 : 4000)"
         x-on:connection-restored.window="if (isError) visible = false"
         class="pointer-events-none fixed inset-x-0 top-[calc(0.375rem+env(safe-area-inset-top))] z-40 flex justify-center px-4 md:top-16" role="status" aria-live="polite">
        <p x-show="visible" x-cloak x-transition.opacity x-bind:class="isError ? 'border-red-500/50' : 'border-emerald-500/40'"
           class="flex max-w-md min-w-0 items-center gap-2.5 rounded-xl border bg-stone-900 px-4 py-2.5 text-sm font-medium text-stone-100 shadow-2xl shadow-black/60">
            <svg x-show="! isError" class="size-5 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7" /></svg>
            <svg x-show="isError" class="size-5 shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v5M12 16.5v.01M12 3a9 9 0 1 1 0 18 9 9 0 0 1 0-18z" /></svg>
            <span x-text="message" class="min-w-0 wrap-anywhere"></span>
        </p>
    </div>
@endpersist
