@php
    $fieldBase =
        'w-full rounded-md border bg-white px-2.5 py-2 text-[13px] text-[#0e1a4a] focus:outline-none focus:ring-2';
    $fieldDefault = 'border-[#e2e5ee] focus:border-[#2146d0] focus:ring-[#2146d0]/20';
    $fieldInvalid = 'border-[#e34d43] focus:border-[#e34d43] focus:ring-[#e34d43]/20';
@endphp

<x-layouts.app title="Edit Profile - Circlo">
    <div class="max-w-[600px]">
        <h1 class="text-2xl font-semibold sm:text-[28px]">Edit profile</h1>
        <p class="mt-1 text-[13px] text-[#5b6478]">Other students see your name, pickup point and about text on your
            listings.</p>

        <form method="POST" action="{{ route('profile.update') }}" class="mt-6" novalidate>
            @csrf
            @method('PUT')

            <div class="grid gap-3.5 rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-[18px]">
                <div>
                    <label for="name" class="mb-1 block text-xs font-medium text-[#0e1a4a]">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $student->name) }}"
                        autocomplete="name" required
                        @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
                        class="{{ $fieldBase }} {{ $errors->has('name') ? $fieldInvalid : $fieldDefault }}">
                    @error('name')
                        <p id="name-error" class="mt-1 flex items-center gap-1 text-[11px] text-[#d83b32]">
                            <svg class="size-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                stroke-width="1.5" aria-hidden="true">
                                <circle cx="8" cy="8" r="6.25" />
                                <path d="M8 4.5v4M8 11h.01" stroke-linecap="round" />
                            </svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="student_id" class="mb-1 block text-xs font-medium text-[#0e1a4a]">Student ID</label>
                    <input id="student_id" value="{{ $student->student_id }}" readonly
                        aria-describedby="student-id-hint"
                        class="{{ $fieldBase }} cursor-not-allowed border-[#e2e5ee] bg-[#f3f4f7] text-[#687287]">
                    <p id="student-id-hint" class="mt-1 text-[11px] text-[#687287]">Your Student ID cannot be changed.
                        If it is wrong, contact the admin.</p>
                </div>

                <div class="grid gap-3.5 sm:grid-cols-2">
                    <div>
                        <label for="email" class="mb-1 block text-xs font-medium text-[#0e1a4a]">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $student->email) }}"
                            autocomplete="email" required
                            @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                            class="{{ $fieldBase }} {{ $errors->has('email') ? $fieldInvalid : $fieldDefault }}">
                        @error('email')
                            <p id="email-error" class="mt-1 flex items-center gap-1 text-[11px] text-[#d83b32]">
                                <svg class="size-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                    stroke-width="1.5" aria-hidden="true">
                                    <circle cx="8" cy="8" r="6.25" />
                                    <path d="M8 4.5v4M8 11h.01" stroke-linecap="round" />
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone_number" class="mb-1 block text-xs font-medium text-[#0e1a4a]">Phone</label>
                        <input id="phone_number" name="phone_number" type="tel"
                            value="{{ old('phone_number', $student->phone_number) }}" autocomplete="tel" required
                            @if ($errors->has('phone_number')) aria-invalid="true" aria-describedby="phone-number-error" @endif
                            class="{{ $fieldBase }} {{ $errors->has('phone_number') ? $fieldInvalid : $fieldDefault }}">
                        @error('phone_number')
                            <p id="phone-number-error" class="mt-1 flex items-center gap-1 text-[11px] text-[#d83b32]">
                                <svg class="size-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                    stroke-width="1.5" aria-hidden="true">
                                    <circle cx="8" cy="8" r="6.25" />
                                    <path d="M8 4.5v4M8 11h.01" stroke-linecap="round" />
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="campus_pickup_point" class="mb-1 block text-xs font-medium text-[#0e1a4a]">Campus
                        pickup point</label>
                    <div class="relative">
                        <input id="campus_pickup_point" name="campus_pickup_point" type="text"
                            list="campus-pickup-points"
                            value="{{ old('campus_pickup_point', $student->campus_pickup_point) }}"
                            @if ($errors->has('campus_pickup_point')) aria-invalid="true" aria-describedby="campus-pickup-hint campus-pickup-error" @else aria-describedby="campus-pickup-hint" @endif
                            class="{{ $fieldBase }} pr-8 {{ $errors->has('campus_pickup_point') ? $fieldInvalid : $fieldDefault }}">
                        <svg class="pointer-events-none absolute right-2.5 top-1/2 size-3.5 -translate-y-1/2 text-[#8992a7]"
                            viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"
                            aria-hidden="true">
                            <path d="m4 6 4 4 4-4" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <datalist id="campus-pickup-points">
                        <option value="ITS Library, main entrance"></option>
                        <option value="Campus Library"></option>
                    </datalist>
                    <p id="campus-pickup-hint" class="mt-1 text-[11px] text-[#687287]">Where you usually hand items
                        over.</p>
                    @error('campus_pickup_point')
                        <p id="campus-pickup-error" class="mt-1 text-[11px] text-[#d83b32]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <label for="about" class="text-xs font-medium text-[#0e1a4a]">About</label>
                        <span class="text-[11px] text-[#687287]">Optional</span>
                    </div>
                    <textarea id="about" name="about" rows="4"
                        @if ($errors->has('about')) aria-invalid="true" aria-describedby="about-error" @endif
                        class="{{ $fieldBase }} resize-y leading-relaxed {{ $errors->has('about') ? $fieldInvalid : $fieldDefault }}">{{ old('about', $student->about) }}</textarea>
                    @error('about')
                        <p id="about-error" class="mt-1 text-[11px] text-[#d83b32]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2">
                <a href="{{ route('profile.show') }}"
                    class="rounded-md border border-[#e2e5ee] bg-white px-4 py-2 text-[13px] font-medium text-[#0e1a4a] hover:bg-[#f4f5f8] focus-visible:outline-2 focus-visible:outline-[#2146d0]">
                    Cancel
                </a>
                <button type="submit"
                    class="rounded-md bg-[#2146d0] px-4 py-2 text-[13px] font-medium text-white hover:bg-[#1b3db7] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2146d0]">
                    Save changes
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
