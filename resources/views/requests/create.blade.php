@php
    $listingType = $listing->listingType->type_name;
    $minimumRentalDays = $listing->listingType->min_rental_days;
    $maximumLoanDays = $listing->listingType->max_loan_days;
    $dailyPrice = (float) $listing->price_per_day;
    $priceLabel = $dailyPrice > 0
        ? 'Rp ' . number_format($dailyPrice, 0, ',', '.') . ' / day'
        : 'Free';
    $actionLabel = $listingType === 'Renting' ? 'Rent' : 'Request';
    $hasDateRangeError = $errors->has('date_range');
    $dateFieldClasses = 'h-10 w-full rounded-md border bg-white px-3 text-sm text-[#0e1a4a] outline-none focus:border-[#2146d0]';
@endphp

<x-layouts.app title="{{ $actionLabel }} {{ $listing->item_name }} - Circlo">
    <div class="mx-auto max-w-[920px]">
        <a href="{{ route('explore.show', $listing) }}"
            class="inline-flex items-center gap-1.5 text-sm text-[#5b6478] hover:text-[#0e1a4a]">
            <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                aria-hidden="true">
                <path d="M10 3 5 8l5 5M5 8h9" />
            </svg>
            Back to item
        </a>
        <h1 class="mt-4 break-words text-2xl font-semibold sm:text-3xl">
            {{ $actionLabel }} {{ $listing->item_name }}
        </h1>

        <form method="POST" action="{{ route('requests.store', $listing) }}"
            class="mt-5 grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]" data-request-form
            data-price-per-day="{{ $dailyPrice }}"
            data-minimum-days="{{ $listingType === 'Renting' ? $minimumRentalDays : '' }}"
            data-maximum-days="{{ $listingType === 'Lending' ? $maximumLoanDays : '' }}">
            @csrf

            <div class="grid min-w-0 gap-4">
                <section class="flex items-center gap-3 rounded-[10px] border border-[#e2e5ee] bg-white p-4"
                    aria-label="Item details">
                    @if ($listing->photos->first())
                        <img src="{{ route('photos.show', $listing->photos->first()->id) }}"
                            alt="{{ $listing->item_name }}"
                            class="size-[72px] shrink-0 rounded-md bg-[#e2e5ee] object-cover">
                    @else
                        <div class="grid size-[72px] shrink-0 place-items-center rounded-md bg-[#e2e5ee] text-xs text-[#687287]">
                            No photo
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-[#0e1a4a]">{{ $listing->item_name }}</p>
                        <p class="mt-0.5 break-words text-sm text-[#5b6478]">
                            {{ $listing->owner->name }} &middot; {{ $listing->pickup_location }}
                        </p>
                        <p class="mt-1 text-sm text-[#0e1a4a]">
                            {{ $priceLabel }}
                            @if ($listingType === 'Renting' && $minimumRentalDays)
                                &middot; Rent for at least {{ $minimumRentalDays }}
                                {{ \Illuminate\Support\Str::plural('day', $minimumRentalDays) }}
                            @elseif ($listingType === 'Lending' && $maximumLoanDays)
                                &middot; Lend for up to {{ $maximumLoanDays }}
                                {{ \Illuminate\Support\Str::plural('day', $maximumLoanDays) }}
                            @endif
                        </p>
                    </div>
                </section>

                @if ($requestBlock)
                    @if ($requestBlock['type'] === 'own_item')
                        <section role="alert"
                            class="flex items-start gap-3 rounded-md border border-[#f1d9a8] bg-[#fff4dd] p-4 text-sm text-[#79500b]">
                            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 16 16" fill="none"
                                stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                                <path d="M8 2 14 13H2L8 2Z" />
                                <path d="M8 6v3m0 2v.1" />
                            </svg>
                            <div>
                                <p class="font-semibold">You cannot request your own item</p>
                                <p class="mt-1">This listing belongs to you. To change its dates or price, edit the
                                    listing instead.</p>
                                <a href="{{ route('listings.edit', $listing) }}"
                                    class="mt-2 inline-flex rounded-md border border-[#e2e5ee] bg-white px-3 py-1.5 font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                                    Edit listing
                                </a>
                            </div>
                        </section>
                    @elseif ($requestBlock['type'] === 'pending_request')
                        <section role="alert"
                            class="flex items-start gap-3 rounded-md border border-[#f1d9a8] bg-[#fff4dd] p-4 text-sm text-[#79500b]">
                            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 16 16" fill="none"
                                stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                                <path d="M8 2 14 13H2L8 2Z" />
                                <path d="M8 6v3m0 2v.1" />
                            </svg>
                            <div>
                                <p class="font-semibold">You already have a pending request for this item</p>
                                <p class="mt-1">Wait for the owner to answer, or cancel that request before sending a
                                    new one.</p>
                                <a href="{{ route('transactions.index', ['tab' => 'pending']) }}"
                                    class="mt-2 inline-flex rounded-md border border-[#e2e5ee] bg-white px-3 py-1.5 font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                                    View your request
                                </a>
                            </div>
                        </section>
                    @else
                        <section role="alert"
                            class="flex items-start gap-3 rounded-md border border-[#f0c7c2] bg-[#fff0ee] p-4 text-sm text-[#bd342a]">
                            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 16 16" fill="none"
                                stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                                <circle cx="8" cy="8" r="6.5" />
                                <path d="M8 5v3.5m0 2v.1" />
                            </svg>
                            <div>
                                <p class="font-semibold">{{ $requestBlock['message'] }}</p>
                                <p class="mt-1 text-[#5b6478]">You can still borrow similar items from other students.
                                    <a href="{{ route('explore.index') }}"
                                        class="font-medium text-[#2146d0] hover:underline">Back to Explore</a>
                                </p>
                            </div>
                        </section>
                    @endif
                @else
                    <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                        aria-label="Request dates and note">
                        @if ($hasDateRangeError)
                            <div role="alert"
                                class="mb-4 flex items-start gap-2 rounded-md border border-[#f0c7c2] bg-[#fff0ee] p-3 text-sm font-medium text-[#bd342a]">
                                <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 16 16" fill="none"
                                    stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                                    <circle cx="8" cy="8" r="6.5" />
                                    <path d="M8 5v3.5m0 2v.1" />
                                </svg>
                                {{ $errors->first('date_range') }}
                            </div>
                        @endif

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="start_date" class="mb-1.5 block text-sm font-medium">Start date</label>
                                <input id="start_date" name="start_date" type="date"
                                    value="{{ old('start_date') }}" min="{{ today()->toDateString() }}"
                                    aria-invalid="{{ $errors->has('start_date') || $hasDateRangeError ? 'true' : 'false' }}"
                                    @if ($errors->has('start_date')) aria-describedby="start-date-error" @endif
                                    class="{{ $dateFieldClasses }} {{ $errors->has('start_date') || $hasDateRangeError ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}"
                                    data-start-date>
                                @error('start_date')
                                    <p id="start-date-error" class="mt-1.5 text-xs text-[#d13d35]">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="end_date" class="mb-1.5 block text-sm font-medium">End date</label>
                                <input id="end_date" name="end_date" type="date"
                                    value="{{ old('end_date') }}" min="{{ today()->toDateString() }}"
                                    aria-invalid="{{ $errors->has('end_date') || $hasDateRangeError ? 'true' : 'false' }}"
                                    @if ($errors->has('end_date')) aria-describedby="end-date-error" @endif
                                    class="{{ $dateFieldClasses }} {{ $errors->has('end_date') || $hasDateRangeError ? 'border-[#e34d43]' : 'border-[#d8deeb]' }}"
                                    data-end-date>
                                @error('end_date')
                                    <p id="end-date-error" class="mt-1.5 flex items-start gap-1.5 text-xs text-[#d13d35]">
                                        <svg class="mt-0.5 size-3.5 shrink-0" viewBox="0 0 16 16" fill="none"
                                            stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                                            <circle cx="8" cy="8" r="6.5" />
                                            <path d="M8 5v3.5m0 2v.1" />
                                        </svg>
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-5">
                            <div class="flex items-center justify-between gap-3">
                                <label for="note" class="text-sm font-medium">Note to the owner</label>
                                <span class="text-sm text-[#687287]">Optional</span>
                            </div>
                            <textarea id="note" name="note" rows="4" maxlength="500"
                                class="mt-1.5 w-full resize-y rounded-md border border-[#d8deeb] px-3 py-2.5 text-sm text-[#0e1a4a] outline-none placeholder:text-[#8991a5] focus:border-[#2146d0]"
                                data-note>{{ old('note') }}</textarea>
                            @error('note')
                                <p class="mt-1 text-xs text-[#d13d35]">{{ $message }}</p>
                            @enderror
                            <p class="mt-2 text-xs text-[#5b6478]">What you need it for and when you can pick it up.</p>
                        </div>
                    </section>
                @endif
            </div>

            <aside class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5">
                <p class="text-sm text-[#5b6478]">Estimated total</p>
                <p class="mt-1 text-3xl font-semibold text-[#0e1a4a]" data-estimated-total>
                    {{ old('start_date') && old('end_date') && old('end_date') >= old('start_date')
                        ? ($dailyPrice > 0
                            ? 'Rp ' . number_format((int) ((\Illuminate\Support\Carbon::parse(old('start_date'))->diffInDays(\Illuminate\Support\Carbon::parse(old('end_date'))) + 1) * $dailyPrice), 0, ',', '.')
                            : 'Free')
                        : 'Rp 0' }}
                </p>
                <p class="mt-1 text-sm leading-relaxed text-[#5b6478]" data-estimate-details>
                    @if (old('start_date') && old('end_date') && old('end_date') >= old('start_date'))
                        {{ (int) \Illuminate\Support\Carbon::parse(old('start_date'))->diffInDays(\Illuminate\Support\Carbon::parse(old('end_date'))) + 1 }}
                        {{ \Illuminate\Support\Str::plural('day', (int) \Illuminate\Support\Carbon::parse(old('start_date'))->diffInDays(\Illuminate\Support\Carbon::parse(old('end_date'))) + 1) }}
                        @if ($dailyPrice > 0)
                            &times; {{ $priceLabel }}
                        @endif
                        <span class="block" data-estimate-dates>
                            {{ \Illuminate\Support\Carbon::parse(old('start_date'))->format('j M') }} -
                            {{ \Illuminate\Support\Carbon::parse(old('end_date'))->format('j M Y') }}
                        </span>
                    @else
                        Choose your dates to see the total.
                    @endif
                </p>

                <div class="mt-4 border-t border-[#e2e5ee] pt-4">
                    <p class="text-sm leading-relaxed text-[#5b6478]">
                        You pay the owner at pickup. Circlo never handles money and nothing is sold.
                    </p>
                </div>

                @if ($requestBlock)
                    <button type="submit" disabled
                        class="mt-5 w-full cursor-not-allowed rounded-md bg-[#aab8ec] px-4 py-3 text-sm font-medium text-white">
                        Send request
                    </button>
                @else
                    <button type="submit"
                        class="mt-5 w-full rounded-md bg-[#2146d0] px-4 py-3 text-sm font-medium text-white hover:bg-[#1b3db7] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2146d0]">
                        Send request
                    </button>
                @endif
                <a href="{{ route('explore.show', $listing) }}"
                    class="mt-2 block w-full rounded-md border border-[#d8deeb] bg-white px-4 py-2.5 text-center text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                    Cancel
                </a>
            </aside>
        </form>
    </div>
</x-layouts.app>
