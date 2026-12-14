@php
    $selectClasses =
        'w-full rounded-md border border-[#e2e5ee] bg-white px-3 py-2 text-sm text-[#0e1a4a] focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/20';
@endphp

<x-layouts.app title="Explore - Circlo">
    <div>
        <h1 class="text-3xl font-semibold">Explore</h1>
        <p class="mt-1 text-[15px] text-[#5b6478]">Everything students at ITS are sharing, lending and renting right
            now.</p>

        <form method="GET" action="{{ route('explore.index') }}"
            class="mt-6 rounded-[10px] border border-[#e2e5ee] bg-white p-4">
            <div class="flex flex-col gap-2 sm:flex-row">
                <label for="q" class="sr-only">Search by name or description</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}"
                    placeholder="Search by name or description"
                    class="min-w-0 flex-1 rounded-md border border-[#e2e5ee] bg-white px-3.5 py-2 text-sm text-[#0e1a4a] placeholder:text-[#8992a7] focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/20">
                <button type="submit"
                    class="rounded-md bg-[#2146d0] px-4 py-2 text-sm font-medium text-white hover:bg-[#1b3db7] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2146d0]">
                    Search
                </button>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end">
                <div>
                    <label for="category_id" class="mb-1 block text-sm font-medium text-[#0e1a4a]">Category</label>
                    <select id="category_id" name="category_id" class="{{ $selectClasses }}">
                        <option value="">All categories</option>
                        @foreach ($categories as $categoryId => $categoryName)
                            <option value="{{ $categoryId }}" @selected(request('category_id') == $categoryId)>
                                {{ $categoryName }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="listing_type_id" class="mb-1 block text-sm font-medium text-[#0e1a4a]">Listing
                        type</label>
                    <select id="listing_type_id" name="listing_type_id" class="{{ $selectClasses }}">
                        <option value="">All types</option>
                        @foreach ($types as $typeId => $typeName)
                            <option value="{{ $typeId }}" @selected(request('listing_type_id') == $typeId)>
                                {{ $typeName }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="availability" class="mb-1 block text-sm font-medium text-[#0e1a4a]">Availability</label>
                    <select id="availability" name="availability" class="{{ $selectClasses }}">
                        <option value="">Any availability</option>
                        <option value="Available" @selected(request('availability') === 'Available')>Available</option>
                        <option value="Booked" @selected(request('availability') === 'Booked')>Booked</option>
                    </select>
                </div>

                <a href="{{ route('explore.index') }}"
                    class="px-2 py-2 text-center text-sm text-[#8992a7] hover:text-[#0e1a4a] lg:mb-px">
                    Clear filters
                </a>
            </div>
        </form>

        <p class="mt-6 text-sm text-[#5b6478]">{{ $listings->total() }}
            {{ \Illuminate\Support\Str::plural('item', $listings->total()) }}</p>

        @if ($listings->isEmpty())
            <section
                class="mt-4 min-h-[280px] rounded-[10px] border border-[#d8deeb] bg-white p-6 sm:p-10"
                aria-labelledby="empty-explore-title">
                <div class="max-w-[440px]">
                    <span class="mb-4 grid size-11 place-items-center rounded-md bg-[#f4f5f8] text-[#0e1a4a]">
                        <x-icon name="compass" class="size-5" />
                    </span>
                    <h2 id="empty-explore-title" class="text-lg font-semibold text-[#0e1a4a]">
                        {{ $hasFilters ? 'No matching items' : 'No items are available yet' }}
                    </h2>
                    <p class="mt-1.5 text-[15px] leading-relaxed text-[#5b6478]">
                        @if ($hasFilters)
                            Try adjusting your search or filters. Add something you own so others can borrow it.
                        @else
                            Nobody has listed anything yet. Add something you own so others can borrow it.
                        @endif
                    </p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <a href="{{ route('listings.create') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-[#2146d0] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#1b3db7] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2146d0]">
                            <x-icon name="plus" class="size-4" />
                            Add item
                        </a>
                        @if ($hasFilters)
                            <a href="{{ route('explore.index') }}"
                                class="inline-flex items-center rounded-md px-3 py-2.5 text-sm font-medium text-[#5b6478] hover:bg-[#f4f5f8]">
                                Clear filters
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($listings as $listing)
                    <x-listing-card :listing="$listing" />
                @endforeach
            </div>

            <div class="mt-6 flex flex-col gap-3 border-t border-[#e2e5ee] pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-[#687287]">
                    Showing {{ $listings->firstItem() }}-{{ $listings->lastItem() }} of {{ $listings->total() }}
                </p>

                @if ($listings->hasPages())
                    <nav class="flex items-center justify-end gap-1.5" aria-label="Pagination">
                        @if ($listings->onFirstPage())
                            <span
                                class="inline-flex h-8 cursor-not-allowed items-center gap-1 rounded-md border border-[#e2e5ee] px-2 text-[11px] text-[#aeb5c5]"
                                aria-disabled="true">
                                <span aria-hidden="true">&lsaquo;</span>
                                Previous
                            </span>
                        @else
                            <a href="{{ $listings->previousPageUrl() }}" rel="prev"
                                class="inline-flex h-8 items-center gap-1 rounded-md border border-[#e2e5ee] px-2 text-[11px] text-[#0e1a4a] hover:bg-[#f4f5f8]">
                                <span aria-hidden="true">&lsaquo;</span>
                                Previous
                            </a>
                        @endif

                        @foreach ($listings->getUrlRange(1, $listings->lastPage()) as $page => $url)
                            @if ($page === $listings->currentPage())
                                <span
                                    class="grid size-8 place-items-center rounded-md bg-[#0e1a4a] text-xs font-medium text-white"
                                    aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}"
                                    class="grid size-8 place-items-center rounded-md text-xs text-[#0e1a4a] hover:bg-[#f4f5f8]">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if ($listings->hasMorePages())
                            <a href="{{ $listings->nextPageUrl() }}" rel="next"
                                class="inline-flex h-8 items-center gap-1 rounded-md border border-[#e2e5ee] px-2 text-[11px] text-[#0e1a4a] hover:bg-[#f4f5f8]">
                                Next
                                <span aria-hidden="true">&rsaquo;</span>
                            </a>
                        @else
                            <span
                                class="inline-flex h-8 cursor-not-allowed items-center gap-1 rounded-md border border-[#e2e5ee] px-2 text-[11px] text-[#aeb5c5]"
                                aria-disabled="true">
                                Next
                                <span aria-hidden="true">&rsaquo;</span>
                            </span>
                        @endif
                    </nav>
                @endif
            </div>
        @endif
    </div>
</x-layouts.app>
