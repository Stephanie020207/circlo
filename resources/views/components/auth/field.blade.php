@props(['label', 'name', 'type' => 'text', 'placeholder' => null, 'hint' => null, 'autocomplete' => null])
@php
    $error = $errors->first($name);
    $isPassword = $type === 'password';
@endphp
<div {{ $attributes->class(['mb-5']) }}>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-[#0e1a4a]">{{ $label }}</label>

    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            value="{{ $isPassword ? '' : old($name) }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $name }}-message" @elseif ($hint) aria-describedby="{{ $name }}-message" @endif
            class="w-full rounded-md border bg-white px-3.5 py-2.5 text-[15px] text-[#0e1a4a] placeholder:text-[#9aa1b3] focus:outline-none focus:ring-2 {{ $isPassword ? 'pr-11' : '' }}
                      {{ $error ? 'border-[#b9322a] focus:ring-[#b9322a]/20' : 'border-[#e2e5ee] focus:border-[#2146d0] focus:ring-[#2146d0]/20' }}">

        @if ($isPassword)
            <button type="button" data-toggle-password="{{ $name }}" aria-label="Show password"
                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-[#5b6478] hover:text-[#0e1a4a]">
                <svg data-eye class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path
                        d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0" />
                    <circle cx="12" cy="12" r="3" />
                </svg>
                <svg data-eye-off class="hidden size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path
                        d="M10.73 5.08A10.43 10.43 0 0 1 12 5c4.5 0 8.3 2.7 9.94 6.65a1 1 0 0 1 0 .7 10.6 10.6 0 0 1-1.7 2.8" />
                    <path
                        d="M6.61 6.61A13.5 13.5 0 0 0 2.06 11.65a1 1 0 0 0 0 .7C3.7 16.3 7.5 19 12 19a9.7 9.7 0 0 0 5.39-1.61" />
                    <path d="M2 2l20 20" />
                    <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" />
                </svg>
            </button>
        @endif
    </div>

    @if ($error)
        <p id="{{ $name }}-message" class="mt-1.5 flex items-start gap-1.5 text-sm text-[#b9322a]">
            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 8v4" />
                <path d="M12 16h.01" />
            </svg>
            <span>{{ $error }}</span>
        </p>
    @elseif ($hint)
        <p id="{{ $name }}-message" class="mt-1.5 text-sm text-[#5b6478]">{{ $hint }}</p>
    @endif
</div>
