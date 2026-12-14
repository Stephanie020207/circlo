@props(['variant' => 'on-white'])
<span
    {{ $attributes->class([
        'inline-flex h-9 w-[140px] items-center justify-center overflow-hidden rounded-sm',
        'bg-[#0e1a4a]' => $variant !== 'on-navy',
    ]) }}>
    <img src="{{ asset('images/logocirclo.svg') }}" alt="" class="h-auto w-full">
</span>
