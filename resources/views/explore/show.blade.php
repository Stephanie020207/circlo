@php
    $ownerReviewCount = (int) $ownerReviewStats->count;
    $ownerReviewAverage = (float) $ownerReviewStats->average;
    $filledOwnerStars = (int) round($ownerReviewAverage);
    $ownerInitials = collect(preg_split('/\s+/', trim($listing->owner->name)))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->join('');
    $memberSince = \Illuminate\Support\Carbon::parse(
        $listing->owner->member_since ?? $listing->owner->created_at,
    )->format('M Y');
    $listingType = $listing->listingType->type_name;
    $minimumRentalDays = $listing->listingType->min_rental_days;
    $photo = $listing->photos->first();
@endphp

<x-layouts.app title="{{ $listing->item_name }} - Circlo">
    <div class="mx-auto max-w-[1080px]">
        <a href="{{ $isAdmin ? route('admin.listings.index') : route('explore.index') }}"
            class="inline-flex items-center gap-1.5 text-xs text-[#5b6478] hover:text-[#0e1a4a]">
            <span aria-hidden="true">&larr;</span>
            {{ $isAdmin ? 'Back to Listings' : 'Back to Explore' }}
        </a>

        <div class="mt-4 grid items-start gap-5 lg:grid-cols-[minmax(0,1.25fr)_minmax(280px,1fr)]">
            <div class="grid min-w-0 gap-4">
                @if ($photo)
                    <img src="{{ route('photos.show', $photo->id) }}" alt="{{ $listing->item_name }}"
                        class="aspect-[4/3] w-full rounded-[10px] bg-[#e2e5ee] object-cover">
                    @if ($listing->photos->count() > 1)
                        <div class="grid grid-cols-4 gap-2">
                            @foreach ($listing->photos->skip(1) as $additionalPhoto)
                                <img src="{{ route('photos.show', $additionalPhoto->id) }}"
                                    alt="{{ $listing->item_name }} photo {{ $loop->iteration + 1 }}"
                                    class="aspect-[4/3] w-full rounded-md bg-[#e2e5ee] object-cover">
                            @endforeach
                        </div>
                    @endif
                @else
                    <div
                        class="grid aspect-[4/3] place-items-center rounded-[10px] bg-[#e2e5ee] text-sm text-[#687287]">
                        No photo available
                    </div>
                @endif

                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="about-item-title">
                    <h2 id="about-item-title" class="text-sm font-semibold text-[#0e1a4a]">About this item</h2>
                    <p class="mt-3 whitespace-pre-line text-xs leading-relaxed text-[#0e1a4a]">
                        {{ $listing->description }}</p>

                    <dl class="mt-4 grid gap-x-6 gap-y-3 border-t border-[#e2e5ee] pt-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-[11px] text-[#687287]">Condition</dt>
                            <dd class="mt-0.5 text-xs text-[#0e1a4a]">{{ $listing->condition }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] text-[#687287]">Category</dt>
                            <dd class="mt-0.5 text-xs text-[#0e1a4a]">{{ $listing->category->category_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] text-[#687287]">Listing type</dt>
                            <dd class="mt-0.5 text-xs text-[#0e1a4a]">
                                {{ $listingType }}
                                @if ($listingType === 'Renting' && $minimumRentalDays)
                                    &middot; Rent for at least {{ $minimumRentalDays }}
                                    {{ \Illuminate\Support\Str::plural('day', $minimumRentalDays) }}
                                @endif
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[11px] text-[#687287]">Pickup location</dt>
                            <dd class="mt-0.5 break-words text-xs text-[#0e1a4a]">{{ $listing->pickup_location }}</dd>
                        </div>
                    </dl>
                </section>

                <x-item-reviews :reviews="$itemReviews" :review-count="$itemReviewStats->count" :review-average="$itemReviewStats->average" />
            </div>

            <aside class="grid gap-4">
                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5">
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                        @if ($isAdmin)
                            <x-status-badge :status="$listing->listing_status" />
                        @endif
                        @if ($listing->availability === 'Booked')
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-[#fdf3df] px-2.5 py-1 font-medium text-[#8a5700]">
                                <span class="size-1.5 rounded-full bg-current"></span>Booked
                            </span>
                        @else
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-[#e4f4ec] px-2.5 py-1 font-medium text-[#12734c]">
                                <span class="size-1.5 rounded-full bg-current"></span>Available
                            </span>
                        @endif
                        <span class="text-[#687287]">{{ $listing->category->category_name }} &middot;
                            {{ $listingType }}</span>
                    </div>

                    <h1 class="mt-2 text-xl font-semibold text-[#0e1a4a]">{{ $listing->item_name }}</h1>
                    <p class="mt-2 text-xl font-semibold text-[#0e1a4a]">
                        {{ $listing->price_per_day > 0 ? 'Rp ' . number_format($listing->price_per_day, 0, ',', '.') . ' / day' : 'Free' }}
                    </p>
                    @if ($listingType === 'Renting' && $minimumRentalDays)
                        <p class="mt-1 text-[11px] text-[#5b6478]">Rent for at least {{ $minimumRentalDays }}
                            {{ \Illuminate\Support\Str::plural('day', $minimumRentalDays) }}</p>
                    @endif

                    <div class="mt-4 flex items-start gap-2 border-t border-[#e2e5ee] pt-3 text-xs leading-relaxed text-[#0e1a4a]">
                        <svg class="mt-0.5 size-3.5 shrink-0 text-[#687287]" viewBox="0 0 16 16" fill="none"
                            stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                            <path d="M13 6.7c0 3.4-5 7.3-5 7.3S3 10.1 3 6.7a5 5 0 1 1 10 0Z" />
                            <circle cx="8" cy="6.5" r="1.6" />
                        </svg>
                        <span>{{ $listing->pickup_location }}</span>
                    </div>

                    <div class="mt-3">
                        @if ($isAdmin)
                            <p class="text-xs text-[#5b6478]">Admin preview. Borrowing and reporting are unavailable.</p>
                        @elseif ((int) $listing->owner_id === (int) auth()->id())
                            <p class="mb-2 text-xs text-[#5b6478]">This is your own listing.</p>
                            <a href="{{ route('listings.edit', $listing) }}"
                                class="flex w-full items-center justify-center rounded-md bg-[#2146d0] px-4 py-2.5 text-xs font-medium text-white hover:bg-[#1b3db7]">
                                Edit listing
                            </a>
                        @elseif ($listing->availability === 'Booked')
                            <button type="button" disabled
                                class="w-full cursor-not-allowed rounded-md bg-[#d3d8ea] px-4 py-2.5 text-xs font-medium text-[#687287]">
                                Currently borrowed
                            </button>
                        @else
                            <a href="{{ route('requests.create', $listing) }}"
                                class="flex w-full items-center justify-center rounded-md bg-[#2146d0] px-4 py-2.5 text-xs font-medium text-white hover:bg-[#1b3db7]">
                                {{ $listingType === 'Renting' ? 'Rent' : 'Request to borrow' }}
                            </a>
                        @endif
                    </div>

                    @if (! $isAdmin && (int) $listing->owner_id !== (int) auth()->id())
                        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2 border-t border-[#e2e5ee] pt-3">
                            <a href="{{ route('reports.create', ['listing' => $listing, 'target' => 'listing']) }}"
                                class="inline-flex items-center gap-1 text-[10px] text-[#687287] hover:text-[#0e1a4a]">
                                <svg class="size-3" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                    stroke-width="1.2" aria-hidden="true">
                                    <path d="M4 14V2" />
                                    <path d="M4 3c3-2 5 2 9 0v6c-4 2-6-2-9 0" />
                                </svg>
                                Report listing
                            </a>
                            <a href="{{ route('reports.create', ['listing' => $listing, 'target' => 'owner']) }}"
                                class="inline-flex items-center gap-1 text-[10px] text-[#687287] hover:text-[#0e1a4a]">
                                <svg class="size-3" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                    stroke-width="1.2" aria-hidden="true">
                                    <circle cx="8" cy="5" r="2.5" />
                                    <path d="M3 14v-1a5 5 0 0 1 10 0v1" />
                                </svg>
                                Report owner
                            </a>
                        </div>
                    @endif
                </section>

                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="owner-title">
                    <h2 id="owner-title" class="text-[11px] text-[#687287]">Owner</h2>
                    <div class="mt-2.5 flex items-center gap-3">
                        <span
                            class="grid size-9 shrink-0 place-items-center rounded-full bg-[#e6e6f5] text-xs font-semibold text-[#3b3f7a]">
                            {{ $ownerInitials }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-medium text-[#0e1a4a]">{{ $listing->owner->name }}</p>
                            <p class="mt-0.5 text-[10px] text-[#687287]">Member since {{ $memberSince }}</p>
                        </div>
                    </div>
                    <div class="mt-2 flex items-center gap-1.5 text-[10px]">
                        @if ($ownerReviewCount > 0)
                            <span class="text-[#d9981e]" role="img"
                                aria-label="{{ number_format($ownerReviewAverage, 1) }} out of 5 stars">
                                {{ str_repeat('★', $filledOwnerStars) }}<span
                                    class="text-[#d3d8ea]">{{ str_repeat('★', 5 - $filledOwnerStars) }}</span>
                            </span>
                            <span class="text-[#0e1a4a]">{{ number_format($ownerReviewAverage, 1) }}
                                ({{ $ownerReviewCount }})</span>
                        @else
                            <span class="text-[#687287]">No owner ratings yet</span>
                        @endif
                    </div>
                </section>
            </aside>
        </div>
    </div>
</x-layouts.app>
