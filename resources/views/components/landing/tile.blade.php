@props(['src' => null, 'label', 'price'])
{{-- A hero photo tile with a white caption chip --}}
<div {{ $attributes->merge(['class' => 'relative min-h-0 overflow-hidden rounded-lg bg-[var(--chip)]']) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $label }}" class="absolute inset-0 size-full object-cover">
    @endif
    <div class="absolute bottom-3 left-3 rounded-md bg-white px-3 py-2 shadow-sm">
        <p class="text-[11px] leading-tight text-[var(--muted)]">{{ $label }}</p>
        <p class="mt-0.5 text-sm font-semibold leading-tight text-[var(--navy)]">{{ $price }}</p>
    </div>
</div>
