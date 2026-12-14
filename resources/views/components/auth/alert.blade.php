@props(['type' => 'info'])
@php
    $styles = [
        'warning' => 'bg-[#fdf3df] border-[#f1dfb4] text-[#5c3a00]',
        'success' => 'bg-[#e4f4ec] border-[#bfe3d0] text-[#0c5a3a]',
        'danger' => 'bg-[#fbecea] border-[#f1c8c4] text-[#8f2a23]',
        'info' => 'bg-[#f4f5f8] border-[#e2e5ee] text-[#0e1a4a]',
    ];
@endphp
<div role="{{ $type === 'danger' ? 'alert' : 'status' }}"
    class="mb-5 flex items-start gap-2.5 rounded-md border px-3.5 py-3 text-sm {{ $styles[$type] ?? $styles['info'] }}">
    <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @if ($type === 'warning')
            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
            <path d="M12 9v4" />
            <path d="M12 17h.01" />
        @elseif ($type === 'success')
            <circle cx="12" cy="12" r="10" />
            <path d="m9 12 2 2 4-4" />
        @elseif ($type === 'danger')
            <circle cx="12" cy="12" r="10" />
            <path d="M12 8v4" />
            <path d="M12 16h.01" />
        @else
            <circle cx="12" cy="12" r="10" />
            <path d="M12 16v-4" />
            <path d="M12 8h.01" />
        @endif
    </svg>
    <span>{{ $slot }}</span>
</div>
