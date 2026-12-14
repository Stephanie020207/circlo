@php
    $isEditing = $listing !== null;
    $isLoanLocked = $activeTransaction !== null;
    $photoMessages = collect($errors->getMessages())
        ->filter(fn (array $messages, string $field): bool => $field === 'photos' || str_starts_with($field, 'photos.'))
        ->flatten();
    $hasPhotoErrors = $photoMessages->isNotEmpty();
    $selectedTypeId = old('listing_type_id', $listing?->listing_type_id);
    $selectedType = $types->get($selectedTypeId);
    $selectedTypeSettings = $typeSettings->get($selectedTypeId);
    $showPrice = in_array($selectedType, ['Lending', 'Renting'], true);
    $typeDescriptions = [
        'Sharing' => 'Always free',
        'Lending' => 'Free or a daily fee, with a maximum loan',
        'Renting' => 'Daily price, with a minimum rental',
    ];
    $initialPhotoIds = old('existing_photos');

    if ($initialPhotoIds === null) {
        $initialPhotoIds = $existingPhotos
            ->values()
            ->mapWithKeys(fn ($photo, int $index): array => [$index => $photo->id])
            ->all();
    }

    $initialPhotos = collect($initialPhotoIds)
        ->mapWithKeys(fn ($photoId, $index): array => [
            $index => $existingPhotos->firstWhere('id', (int) $photoId),
        ])
        ->filter();
@endphp

<x-layouts.app title="{{ $isEditing ? 'Edit item' : 'Add item' }} - Circlo">
    <div class="max-w-[768px]">
        <a href="{{ route('listings.index') }}"
            class="inline-flex items-center gap-1.5 text-xs text-[#5b6478] hover:text-[#0e1a4a]">
            <svg class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                aria-hidden="true">
                <path d="M10 3 5 8l5 5M5 8h9" />
            </svg>
            Back to My items
        </a>
        <header class="mb-5 mt-3">
            <h1 class="text-2xl font-semibold">{{ $isEditing ? 'Edit item' : 'Add item' }}</h1>
            <p class="mt-1 text-xs text-[#5b6478]">
                {{ $isEditing ? 'Changes show on the listing right away.' : 'You\'ll see a preview before anything is published.' }}
            </p>
        </header>

        @if ($activeTransaction)
            <div role="alert"
                class="mb-3 flex items-start gap-2 rounded-md border border-[#f1d9a8] bg-[#fff4dd] p-3 text-xs text-[#79500b]">
                <svg class="mt-0.5 size-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                    stroke-width="1.3" aria-hidden="true">
                    <path d="M8 2 14 13H2L8 2Z" />
                    <path d="M8 6v3m0 2v.1" />
                </svg>
                <p>
                    <span class="font-semibold">Editing and deleting are turned off during an active loan.</span>
                    {{ $activeTransaction->sharingRequest->requester->name }} has this item until
                    {{ $activeTransaction->end_date->format('j M Y') }}. You can make changes after you confirm the return.
                </p>
            </div>
        @endif

        @if ($isEditing)
            <form id="delete-listing-form" method="POST" action="{{ route('listings.destroy', $listing) }}"
                onsubmit="return confirm('Remove this listing?')">
                @csrf
                @method('DELETE')
            </form>
        @endif

        <form method="POST"
            action="{{ $isEditing ? route('listings.update', $listing) : route('listings.store') }}"
            enctype="multipart/form-data" class="space-y-3" data-listing-form>
            @csrf
            @if ($isEditing)
                @method('PUT')
                <input type="hidden" name="photo_state_submitted" value="1">
            @endif

            <fieldset @disabled($isLoanLocked) class="grid gap-3 {{ $isLoanLocked ? 'opacity-70' : '' }}">
            <section class="rounded-md border border-[#e2e5ee] bg-white p-3 sm:p-4" aria-labelledby="photos-heading">
                <h2 id="photos-heading" class="text-sm font-semibold">Photos</h2>
                <p class="mt-1 text-xs text-[#5b6478]">Show the item clearly in daylight. Include any scratches or
                    missing parts.</p>

                <div class="mt-3 grid grid-cols-5 gap-1.5 sm:gap-2" data-photo-grid>
                    @for ($index = 0; $index < 5; $index++)
                        @php
                            $photo = $initialPhotos->get($index);
                            $hasSlotError = $errors->has('photos') || $errors->has("photos.$index");
                        @endphp
                        <div class="relative aspect-square overflow-hidden rounded-md border {{ $hasSlotError ? 'border-[#e34d43] bg-[#fff7f6]' : ($photo ? 'border-solid border-[#d8deeb] bg-white' : 'border-dashed border-[#d8deeb] bg-white') }}"
                            data-photo-slot data-index="{{ $index }}">
                            @if ($isEditing && $photo)
                                <input type="hidden" name="existing_photos[{{ $index }}]"
                                    value="{{ $photo->id }}" data-existing-photo-id>
                            @endif
                            <input id="photo-{{ $index }}" name="photos[{{ $index }}]" type="file"
                                accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="sr-only" tabindex="-1"
                                aria-label="{{ $photo ? 'Replace photo ' . ($index + 1) : 'Add photo ' . ($index + 1) }}"
                                data-photo-input>
                            <button type="button"
                                aria-label="{{ $photo ? 'Replace photo ' . ($index + 1) : ($index === 0 ? 'Add a photo' : 'Add photo ' . ($index + 1)) }}"
                                class="absolute inset-0 flex flex-col items-center justify-center gap-1 text-[10px] text-[#5b6478] hover:bg-[#f8f9fc] {{ $photo ? 'hidden' : '' }}"
                                data-photo-add>
                                @if ($index === 0)
                                    <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                        stroke-width="1.1" aria-hidden="true">
                                        <path d="M2.5 2.5h7v3h4v8h-11z" />
                                        <path d="M9.5 2.5v3h4M4.5 11l2-2 1.5 1.5L10 8l2.5 3" />
                                    </svg>
                                    <span data-photo-placeholder>Add photo</span>
                                @else
                                    <span data-photo-placeholder>{{ $index + 1 }}</span>
                                @endif
                            </button>

                            <div class="absolute inset-0 {{ $photo ? '' : 'hidden' }}" data-photo-preview>
                                <img @if ($photo) src="{{ route('photos.show', $photo->id) }}"
                                    data-persisted-src="{{ route('photos.show', $photo->id) }}" @endif
                                    class="h-full w-full object-cover" alt="{{ $photo ? $listing->item_name : '' }}"
                                    data-photo-image>
                                @if ($index === 0)
                                    <span
                                        class="absolute bottom-1 left-1 rounded bg-[#0e1a4a]/85 px-1.5 py-0.5 text-[9px] font-medium text-white">Cover</span>
                                @endif
                                <div class="absolute right-1 top-1 flex items-center gap-1">
                                    <button type="button" data-photo-replace data-index="{{ $index }}"
                                        class="rounded bg-white/95 px-1.5 py-0.5 text-[9px] font-medium text-[#0e1a4a] shadow-sm hover:bg-white">
                                        Replace
                                    </button>
                                    <button type="button" data-photo-remove data-index="{{ $index }}"
                                        aria-label="Remove photo {{ $index + 1 }}"
                                        class="grid size-5 place-items-center rounded bg-white/95 text-xs font-medium text-[#0e1a4a] shadow-sm hover:bg-white">
                                        &times;
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endfor
                </div>

                <p class="mt-1.5 text-[10px] text-[#5b6478] {{ $hasPhotoErrors ? 'hidden' : '' }}" data-photo-count>
                    {{ $initialPhotos->count() }} of 5 photos. JPG or PNG, up to 5 MB each. The first photo is the cover.
                </p>
                <div class="mt-1.5 space-y-1 text-[10px] text-[#d13d35]" aria-live="polite" data-photo-errors
                    @if (!$hasPhotoErrors) hidden @endif>
                    @foreach ($photoMessages as $message)
                        <p class="flex items-center gap-1">
                            <x-icon name="alert" class="size-3" />
                            {{ $message }}
                        </p>
                    @endforeach
                </div>
            </section>

            <section class="rounded-md border border-[#e2e5ee] bg-white p-3 sm:p-4" aria-labelledby="details-heading">
                <h2 id="details-heading" class="text-sm font-semibold">Details</h2>

                <div class="mt-3">
                    <label for="item_name" class="mb-1 block text-[11px] font-medium">Item name</label>
                    <input id="item_name" name="item_name" type="text"
                        value="{{ old('item_name', $listing?->item_name) }}"
                        placeholder="e.g. Canon EOS R50 camera" aria-invalid="{{ $errors->has('item_name') ? 'true' : 'false' }}"
                        @if ($errors->has('item_name')) aria-describedby="item-name-error" @endif
                        class="h-9 w-full rounded-md border px-2.5 text-xs text-[#0e1a4a] outline-none placeholder:text-[#8991a5] focus:border-[#2146d0] {{ $errors->has('item_name') ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}">
                    @error('item_name')
                        <p id="item-name-error" class="mt-1 text-[10px] text-[#d13d35]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="category_id" class="mb-1 block text-[11px] font-medium">Category</label>
                        <div class="relative">
                            <select id="category_id" name="category_id"
                                aria-invalid="{{ $errors->has('category_id') ? 'true' : 'false' }}"
                                @if ($errors->has('category_id')) aria-describedby="category-error" @endif
                                class="h-9 w-full appearance-none rounded-md border bg-white px-2.5 pr-8 text-xs text-[#0e1a4a] outline-none focus:border-[#2146d0] {{ $errors->has('category_id') ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}">
                                <option value="">Choose a category</option>
                                @foreach ($categories as $categoryId => $categoryName)
                                    <option value="{{ $categoryId }}" @selected(old('category_id', $listing?->category_id) == $categoryId)>
                                        {{ $categoryName }}
                                    </option>
                                @endforeach
                            </select>
                            <svg class="pointer-events-none absolute right-2.5 top-1/2 size-3 -translate-y-1/2 text-[#5b6478]"
                                viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                                aria-hidden="true">
                                <path d="m4 6 4 4 4-4" />
                            </svg>
                        </div>
                        @error('category_id')
                            <p id="category-error" class="mt-1 text-[10px] text-[#d13d35]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="condition" class="mb-1 block text-[11px] font-medium">Condition</label>
                        <div class="relative">
                            <select id="condition" name="condition"
                                aria-invalid="{{ $errors->has('condition') ? 'true' : 'false' }}"
                                @if ($errors->has('condition')) aria-describedby="condition-error" @endif
                                class="h-9 w-full appearance-none rounded-md border bg-white px-2.5 pr-8 text-xs text-[#0e1a4a] outline-none focus:border-[#2146d0] {{ $errors->has('condition') ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}">
                                <option value="">Choose the condition</option>
                                @foreach (['New', 'Like new', 'Good', 'Fair'] as $condition)
                                    <option value="{{ $condition }}" @selected(old('condition', $listing?->condition) === $condition)>
                                        {{ $condition }}
                                    </option>
                                @endforeach
                            </select>
                            <svg class="pointer-events-none absolute right-2.5 top-1/2 size-3 -translate-y-1/2 text-[#5b6478]"
                                viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                                aria-hidden="true">
                                <path d="m4 6 4 4 4-4" />
                            </svg>
                        </div>
                        @error('condition')
                            <p id="condition-error" class="mt-1 text-[10px] text-[#d13d35]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-3">
                    <div class="flex items-center justify-between">
                        <label for="description" class="text-[11px] font-medium">Description</label>
                        <span class="text-[10px] text-[#7b8498]">Optional</span>
                    </div>
                    <textarea id="description" name="description" rows="4"
                        placeholder="What is included, size or specs, and anything the borrower should know."
                        aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}"
                        @if ($errors->has('description')) aria-describedby="description-error" @endif
                        class="mt-1 min-h-16 w-full resize-y rounded-md border px-2.5 py-2 text-xs text-[#0e1a4a] outline-none placeholder:text-[#8991a5] focus:border-[#2146d0] {{ $errors->has('description') ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}">{{ old('description', $listing?->description) }}</textarea>
                    @error('description')
                        <p id="description-error" class="mt-1 text-[10px] text-[#d13d35]">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-[10px] text-[#5b6478]">What is included, size or specs, and anything the borrower
                        should know.</p>
                </div>
            </section>

            <section class="rounded-md border border-[#e2e5ee] bg-white p-3 sm:p-4" aria-labelledby="offer-heading">
                <h2 id="offer-heading" class="text-sm font-semibold">How you offer it</h2>
                <p class="mt-1 text-xs text-[#5b6478]">Choose exactly one listing type.</p>

                <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    @foreach ($types as $typeId => $typeName)
                        <label data-listing-type-card
                            class="flex min-h-[54px] cursor-pointer items-start gap-2 rounded-md border p-2.5 {{ $errors->has('listing_type_id') ? 'border-[#e34d43]' : 'border-[#d8deeb] has-[:checked]:border-[#2146d0] has-[:checked]:bg-[#f7f8ff]' }}">
                            <input type="radio" name="listing_type_id" value="{{ $typeId }}"
                                data-listing-type-name="{{ $typeName }}"
                                data-max-loan-days="{{ $typeSettings->get($typeId)?->max_loan_days ?? '' }}"
                                data-min-rental-days="{{ $typeSettings->get($typeId)?->min_rental_days ?? '' }}"
                                @checked($selectedTypeId == $typeId)
                                class="mt-0.5 size-3 accent-[#2146d0]">
                            <span>
                                <span class="block text-[11px] font-semibold">{{ $typeName }}</span>
                                <span class="mt-0.5 block text-[10px] leading-snug text-[#5b6478]">
                                    {{ $typeDescriptions[$typeName] ?? '' }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('listing_type_id')
                    <p class="mt-2 text-[10px] text-[#d13d35]">{{ $message }}</p>
                @enderror

                <div class="mt-3 grid gap-3 sm:grid-cols-2 {{ $showPrice ? '' : 'hidden' }}" data-price-section>
                    <div>
                        <label for="price_per_day" class="mb-1 block text-[11px] font-medium">Price per day (Rp)</label>
                        <input id="price_per_day" name="price_per_day" type="number" min="0" step="1"
                            value="{{ old('price_per_day', $listing?->price_per_day ?? '0') }}"
                            aria-invalid="{{ $errors->has('price_per_day') ? 'true' : 'false' }}"
                            aria-describedby="price-help"
                            class="h-9 w-full rounded-md border px-2.5 text-xs text-[#0e1a4a] outline-none focus:border-[#2146d0] {{ $errors->has('price_per_day') ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}"
                            data-price-input @disabled(!$showPrice)>
                        <p id="price-help" class="mt-1 text-[10px] text-[#5b6478]">For example 25000.</p>
                        @error('price_per_day')
                            <p class="mt-1 text-[10px] text-[#d13d35]">{{ $message }}</p>
                        @enderror
                    </div>
                    <div data-duration-section
                        class="{{ $selectedType === 'Lending' || $selectedType === 'Renting' ? '' : 'hidden' }}">
                        <label for="listing-duration" class="mb-1 block text-[11px] font-medium"
                            data-duration-label>{{ $selectedType === 'Lending' ? 'Maximum loan (days)' : 'Minimum rental (days)' }}</label>
                        <input id="listing-duration" type="number" min="1" readonly
                            value="{{ $selectedType === 'Lending' ? $selectedTypeSettings?->max_loan_days : $selectedTypeSettings?->min_rental_days }}"
                            class="h-9 w-full rounded-md border border-[#d8deeb] bg-white px-2.5 text-xs text-[#0e1a4a]"
                            data-duration-input>
                    </div>
                </div>
                <input type="hidden" name="price_per_day" value="0" data-sharing-price @disabled($showPrice)>
            </section>

            <section class="rounded-md border border-[#e2e5ee] bg-white p-3 sm:p-4"
                aria-labelledby="pickup-heading">
                <h2 id="pickup-heading" class="text-sm font-semibold">Pickup and availability</h2>

                <div class="mt-3">
                    <label for="pickup_location" class="mb-1 block text-[11px] font-medium">Pickup location</label>
                    <div class="relative">
                        <input id="pickup_location" name="pickup_location" type="text" list="pickup-locations"
                            value="{{ old('pickup_location', $listing?->pickup_location) }}" placeholder="Choose a pickup point"
                            aria-invalid="{{ $errors->has('pickup_location') ? 'true' : 'false' }}"
                            @if ($errors->has('pickup_location')) aria-describedby="pickup-location-error" @endif
                            class="h-9 w-full rounded-md border bg-white px-2.5 pr-8 text-xs text-[#0e1a4a] outline-none placeholder:text-[#0e1a4a] focus:border-[#2146d0] {{ $errors->has('pickup_location') ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}">
                        <datalist id="pickup-locations">
                            @foreach ($pickupLocations as $pickupLocation)
                                <option value="{{ $pickupLocation }}"></option>
                            @endforeach
                        </datalist>
                        <svg class="pointer-events-none absolute right-2.5 top-1/2 size-3 -translate-y-1/2 text-[#5b6478]"
                            viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                            aria-hidden="true">
                            <path d="m4 6 4 4 4-4" />
                        </svg>
                    </div>
                    @error('pickup_location')
                        <p id="pickup-location-error" class="mt-1 text-[10px] text-[#d13d35]">{{ $message }}</p>
                    @enderror
                </div>

                <fieldset class="mt-3">
                    <legend class="text-[11px] font-medium">Availability</legend>
                    <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2">
                        @foreach (['Available' => 'Students can request it now.', 'Booked' => 'Shown as booked; you are using it for now.'] as $availability => $helpText)
                            <label class="flex cursor-pointer items-start gap-1.5">
                                <input type="radio" name="availability" value="{{ $availability }}"
                                    @checked(old('availability', $listing?->availability ?? 'Available') === $availability)
                                    class="mt-0.5 size-3 accent-[#2146d0]">
                                <span>
                                    <span class="block text-[11px] font-medium">{{ $availability }}</span>
                                    <span class="mt-0.5 block text-[10px] leading-snug text-[#5b6478]">{{ $helpText }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('availability')
                        <p class="mt-1 text-[10px] text-[#d13d35]">{{ $message }}</p>
                    @enderror
                </fieldset>
            </section>
            </fieldset>

            <div class="flex justify-end gap-2 pb-2">
                @if ($isEditing)
                    <button type="submit" form="delete-listing-form" @disabled($isLoanLocked)
                        class="mr-auto inline-flex h-9 items-center rounded-md border border-[#e4c3c0] bg-white px-3 text-xs font-medium text-[#a73a34] hover:bg-[#fff7f6] disabled:cursor-not-allowed disabled:border-[#e2e5ee] disabled:text-[#8991a5]">
                        Delete listing
                    </button>
                @endif
                <a href="{{ route('listings.index') }}"
                    class="inline-flex h-9 items-center rounded-md border border-[#d8deeb] bg-white px-3 text-xs font-medium hover:bg-[#f8f9fc]">
                    Cancel
                </a>
                <button type="submit" @disabled($isLoanLocked)
                    class="inline-flex h-9 items-center rounded-md bg-[#2146d0] px-3 text-xs font-medium text-white hover:bg-[#1b3db7] disabled:cursor-not-allowed disabled:bg-[#aab8ec]">
                    {{ $isEditing ? 'Save changes' : 'Preview listing' }}
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
