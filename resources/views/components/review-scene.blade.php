@props(['number', 'topic', 'title'])

{{-- Ein Abschnitt („Szene“) des Jahresrückblicks. --}}
<section class="relative border-t border-stone-800 px-5 py-10 sm:px-10 sm:py-14">
    <div class="absolute inset-x-0 -top-px h-px bg-linear-to-r from-transparent via-amber-400/70 via-25% to-transparent" aria-hidden="true"></div>
    <p class="text-xs font-medium tracking-widest text-amber-300 uppercase">Szene {{ sprintf('%02d', $number) }} · {{ $topic }}</p>
    <h3 class="mt-2 max-w-2xl text-3xl font-semibold tracking-tight text-balance sm:text-5xl">{{ $title }}</h3>
    <div class="mt-8">{{ $slot }}</div>
</section>
