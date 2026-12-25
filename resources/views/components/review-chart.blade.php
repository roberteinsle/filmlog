@props(['label', 'bars', 'unit' => ['Sichtung', 'Sichtungen']])

{{-- Säulendiagramm im Jahresrückblick: $bars = Beschriftung → Anzahl, die höchsten Säulen sind hervorgehoben. --}}
@php
    $peak = max(1, ...array_values($bars));
@endphp

<figure {{ $attributes }}>
    <figcaption class="text-xs text-stone-400">{{ $label }}</figcaption>
    <ol class="mt-3 flex gap-1 sm:gap-1.5">
        @foreach ($bars as $name => $value)
            <li class="min-w-0 flex-1 text-center" title="{{ $name }}: {{ $value }} {{ $value === 1 ? $unit[0] : $unit[1] }}">
                <div class="flex h-36 flex-col justify-end" aria-hidden="true">
                    @if ($value > 0)
                        <span @class(['mb-1 text-xs tabular-nums', 'font-semibold text-stone-100' => $value === $peak, 'text-stone-400' => $value !== $peak])>{{ $value }}</span>
                    @endif
                    <span @class(['block min-h-0.5 shrink-0 rounded-t', 'bg-amber-400' => $value === $peak, 'bg-amber-400/35' => $value > 0 && $value !== $peak, 'bg-stone-700' => $value === 0])
                          style="height: {{ round($value / $peak * 80) }}%"></span>
                </div>
                <span class="mt-1.5 block text-[11px] text-stone-400">{{ $name }}</span>
                <span class="sr-only">{{ $value }} {{ $value === 1 ? $unit[0] : $unit[1] }}</span>
            </li>
        @endforeach
    </ol>
</figure>
