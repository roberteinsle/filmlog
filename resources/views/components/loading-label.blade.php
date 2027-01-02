@props(['target', 'busy'])

{{-- Beschriftung eines Knopfs, die beim Warten auf den Server wechselt, z. B. „Speichern“ → „Wird gespeichert …“.
     Erst nach kurzer Verzögerung, damit schnelle Antworten nicht flackern; die sofortige Reaktion kommt aus app.css. --}}
<span wire:loading.remove.delay wire:target="{{ $target }}">{{ $slot }}</span><span wire:loading.delay wire:target="{{ $target }}">{{ $busy }}</span>
