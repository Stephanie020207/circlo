@props(['tone' => 'neutral', 'icon', 'title', 'text', 'href', 'action'])
@php
    $tones = [
        'danger' => ['border-l-[#b9322a]', 'text-[#b9322a]'],
        'info' => ['border-l-[#2146d0]', 'text-[#2146d0]'],
        'warning' => ['border-l-[#8a5700]', 'text-[#8a5700]'],
        'neutral' => ['border-l-[#5b6478]', 'text-[#5b6478]'],
    ];
    [$accent, $iconColor] = $tones[$tone] ?? $tones['neutral'];
@endphp
<div class="flex flex-col rounded-[10px] border border-[#e2e5ee] border-l-[3px] bg-white p-5 {{ $accent }}">
    <div class="flex items-start gap-3">
        <x-icon :name="$icon" class="mt-0.5 size-5 {{ $iconColor }}" />
        <div class="min-w-0">
            <h3 class="font-semibold leading-snug text-[#0e1a4a]">{{ $title }}</h3>
            <p class="mt-1 text-sm leading-relaxed text-[#5b6478]">{{ $text }}</p>
        </div>
    </div>
    <a href="{{ $href }}"
        class="mt-4 inline-flex w-fit items-center gap-1.5 text-sm font-medium text-[#2146d0] hover:underline">
        {{ $action }} <x-icon name="arrow-right" class="size-4" />
    </a>
</div>
