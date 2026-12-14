@php
    $memberSince = \Illuminate\Support\Carbon::parse($owner->member_since ?? $owner->created_at)->format('M Y');
    $ownerInitials = collect(preg_split('/\s+/', trim($owner->name)))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->join('');
    $photo = $listing->photos->first();
    $isOwnerReport = $target === 'owner';
@endphp

<x-layouts.app title="{{ $isOwnerReport ? 'Report a person' : 'Report listing' }} - Circlo">
    <div class="max-w-[600px]">
        <a href="{{ route('explore.show', $listing) }}"
            class="inline-flex items-center gap-1.5 text-xs text-[#5b6478] hover:text-[#0e1a4a]">
            <svg class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                aria-hidden="true">
                <path d="M10 3 5 8l5 5M5 8h9" />
            </svg>
            Back to item
        </a>

        <header class="mt-3">
            <h1 class="text-2xl font-semibold sm:text-[28px]">
                {{ $isOwnerReport ? 'Report a person' : 'Report listing' }}
            </h1>
            <p class="mt-1 text-xs leading-relaxed text-[#5b6478] sm:text-sm">
                Reports go to the campus admins. Tell them what happened; be specific and stick to facts.
            </p>
        </header>

        <section class="mt-5 rounded-[10px] border border-[#e2e5ee] bg-white p-4"
            aria-label="{{ $isOwnerReport ? 'Person being reported' : 'Listing being reported' }}">
            <p class="text-[11px] text-[#5b6478]">
                You are reporting this {{ $isOwnerReport ? 'person' : 'listing' }}
            </p>
            <div class="mt-3 flex items-center gap-3">
                @if ($isOwnerReport)
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-full bg-[#dbe3ff] text-xs font-semibold text-[#2146d0]">
                        {{ $ownerInitials }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-[#0e1a4a]">{{ $owner->name }}</p>
                        <p class="mt-0.5 truncate text-[10px] text-[#5b6478]">
                            {{ $owner->student_id ?? 'Student ID not provided' }} &middot; Member since {{ $memberSince }}
                        </p>
                    </div>
                @else
                    @if ($photo)
                        <img src="{{ route('photos.show', $photo->id) }}" alt="{{ $listing->item_name }}"
                            class="size-10 shrink-0 rounded-md bg-[#e2e5ee] object-cover">
                    @else
                        <span class="grid size-10 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                            <x-icon name="package" class="size-5" />
                        </span>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-[#0e1a4a]">{{ $listing->item_name }}</p>
                        <p class="mt-0.5 truncate text-[10px] text-[#5b6478]">Listed by {{ $owner->name }}</p>
                    </div>
                @endif
            </div>
        </section>

        <form method="POST" action="{{ route('reports.store', ['listing' => $listing, 'target' => $target]) }}"
            enctype="multipart/form-data" class="mt-4">
            @csrf

            <section class="grid gap-3 rounded-[10px] border border-[#e2e5ee] bg-white p-4"
                aria-label="Report details">
                <div>
                    <label for="reason" class="mb-1 block text-[11px] font-medium text-[#0e1a4a]">Reason</label>
                    <div class="relative">
                        <select id="reason" name="reason" required
                            aria-invalid="{{ $errors->has('reason') ? 'true' : 'false' }}"
                            @if ($errors->has('reason')) aria-describedby="reason-error" @endif
                            class="h-9 w-full appearance-none rounded-md border bg-white px-2.5 pr-8 text-xs text-[#0e1a4a] outline-none focus:border-[#2146d0] {{ $errors->has('reason') ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}">
                            <option value="">Choose a reason</option>
                            @foreach ($reasons as $reason)
                                <option value="{{ $reason }}" @selected(old('reason') === $reason)>
                                    {{ $reason }}
                                </option>
                            @endforeach
                        </select>
                        <svg class="pointer-events-none absolute right-2.5 top-1/2 size-3 -translate-y-1/2 text-[#5b6478]"
                            viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                            aria-hidden="true">
                            <path d="m4 6 4 4 4-4" />
                        </svg>
                    </div>
                    @error('reason')
                        <p id="reason-error" class="mt-1 text-[10px] text-[#d13d35]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="mb-1 block text-[11px] font-medium text-[#0e1a4a]">
                        What happened
                    </label>
                    <textarea id="description" name="description" rows="5" maxlength="2000" required
                        aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}"
                        @if ($errors->has('description')) aria-describedby="description-error" @endif
                        class="w-full resize-y rounded-md border px-2.5 py-2 text-xs text-[#0e1a4a] outline-none focus:border-[#2146d0] {{ $errors->has('description') ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}">{{ old('description') }}</textarea>
                    <p class="mt-1 text-[10px] text-[#687287]">
                        Include dates, what was agreed and what went wrong.
                    </p>
                    @error('description')
                        <p id="description-error" class="mt-1 text-[10px] text-[#d13d35]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between gap-3">
                        <label for="evidence_file" class="text-[11px] font-medium text-[#0e1a4a]">Evidence</label>
                        <span class="text-[10px] text-[#687287]">Optional</span>
                    </div>
                    <input id="evidence_file" name="evidence_file" type="file"
                        accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf"
                        aria-invalid="{{ $errors->has('evidence_file') ? 'true' : 'false' }}"
                        aria-describedby="evidence-help @if ($errors->has('evidence_file')) evidence-file-error @endif"
                        class="peer sr-only">
                    <label for="evidence_file"
                        class="mt-1.5 inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-md border bg-white px-3 text-xs font-medium text-[#0e1a4a] hover:bg-[#f8f9fc] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#2146d0] {{ $errors->has('evidence_file') ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}">
                        <svg class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                            stroke-width="1.3" aria-hidden="true">
                            <path d="m6.2 8.7 3.9-3.9a2 2 0 0 1 2.8 2.8L7.3 13a3.3 3.3 0 0 1-4.7-4.7l5.5-5.5a4.2 4.2 0 0 1 5.9 5.9l-5.5 5.5" />
                        </svg>
                        Attach file
                    </label>
                    <span id="evidence-file-name" class="ml-2 hidden text-[10px] text-[#5b6478]"
                        aria-live="polite"></span>
                    <p id="evidence-help" class="mt-1.5 text-[10px] text-[#687287]">
                        Photos or screenshots. PNG, JPG or PDF, up to 10 MB.
                    </p>
                    @error('evidence_file')
                        <p id="evidence-file-error" class="mt-1 text-[10px] text-[#d13d35]">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('explore.show', $listing) }}"
                    class="inline-flex h-9 items-center justify-center rounded-md border border-[#e2e5ee] bg-white px-4 text-xs font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                    Cancel
                </a>
                <button type="submit"
                    class="inline-flex h-9 items-center justify-center rounded-md bg-[#bd342a] px-4 text-xs font-medium text-white hover:bg-[#a92c24]">
                    Submit report
                </button>
            </div>
        </form>
    </div>

    <script>
        (function() {
            var fileInput = document.getElementById('evidence_file');
            var fileName = document.getElementById('evidence-file-name');

            if (fileInput && fileName) {
                fileInput.addEventListener('change', function() {
                    var file = fileInput.files && fileInput.files[0];
                    fileName.textContent = file ? file.name : '';
                    fileName.classList.toggle('hidden', !file);
                });
            }
        })();
    </script>
</x-layouts.app>
