@props(['variant' => 'on-white'])
{{-- The one reusable logo placeholder. Replace its content with the real logo and every page updates. --}}
<span
    {{ $attributes->class([
        'inline-flex h-9 w-[140px] items-center justify-center border border-dashed text-[11px] font-semibold tracking-[0.28em] select-none',
        'border-white/60 text-white' => $variant === 'on-navy',
        'border-[#0e1a4a]/50 text-[#0e1a4a]' => $variant !== 'on-navy',
    ]) }}>LOGO</span>
