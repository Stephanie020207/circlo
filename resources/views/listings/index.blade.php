<x-layouts.app title="My Items - Circlo">
    <div>
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-3xl font-semibold">My items</h1>
                <p class="mt-1 text-[15px] text-[#5b6478]">Your published listings and drafts. Booked items are in an
                    active loan.</p>
            </div>
            <a href="{{ route('listings.create') }}"
                class="inline-flex w-fit items-center gap-2 rounded-md bg-[#2146d0] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#1b3db7] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2146d0]">
                <x-icon name="plus" class="size-4" />
                Add item
            </a>
        </header>

        @if ($listings->isEmpty())
            <section class="mt-6 min-h-[280px] rounded-[10px] border border-[#d8deeb] bg-white p-6 sm:p-10"
                aria-labelledby="empty-listings-title">
                <div class="max-w-[440px]">
                    <span class="mb-4 grid size-11 place-items-center rounded-md bg-[#f4f5f8] text-[#0e1a4a]">
                        <x-icon name="package" class="size-5" />
                    </span>
                    <h2 id="empty-listings-title" class="text-lg font-semibold text-[#0e1a4a]">You have not listed
                        anything yet</h2>
                    <p class="mt-1.5 text-[15px] leading-relaxed text-[#5b6478]">
                        Add a book, a gadget or gear you are not using this month. It takes about two minutes and you
                        decide the dates.
                    </p>
                    <a href="{{ route('listings.create') }}"
                        class="mt-5 inline-flex items-center gap-2 rounded-md bg-[#2146d0] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#1b3db7] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2146d0]">
                        <x-icon name="plus" class="size-4" />
                        Add item
                    </a>
                </div>
            </section>
        @else
            <div class="mt-6 overflow-hidden rounded-[10px] border border-[#e2e5ee] bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                        <caption class="sr-only">Your listed items</caption>
                        <thead class="bg-[#fafbfc] text-[#5b6478]">
                            <tr class="border-b border-[#e2e5ee]">
                                <th scope="col" class="px-3 py-3 font-medium lg:px-4">Item</th>
                                <th scope="col" class="px-3 py-3 font-medium lg:px-4">Category</th>
                                <th scope="col" class="px-3 py-3 font-medium lg:px-4">Type</th>
                                <th scope="col" class="px-3 py-3 font-medium lg:px-4">Availability</th>
                                <th scope="col" class="px-3 py-3 font-medium lg:px-4">Status</th>
                                <th scope="col" class="px-3 py-3 text-right font-medium lg:px-4">
                                    <span class="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e2e5ee]">
                            @foreach ($listings as $listing)
                                @php
                                    $photo = $listing->photos->first();
                                    $price = $listing->price_per_day > 0
                                        ? 'Rp ' . number_format($listing->price_per_day, 0, ',', '.') . ' / day'
                                        : 'Free';
                                @endphp
                                <tr class="group hover:bg-[#fafbfc]">
                                    <th scope="row"
                                        class="min-w-[220px] px-3 py-3 text-left font-normal lg:min-w-[280px] lg:px-4">
                                        <div class="flex items-center gap-3">
                                            @if ($photo)
                                                <img src="{{ route('photos.show', $photo->id) }}"
                                                    alt="{{ $listing->item_name }}" width="48" height="48"
                                                    class="h-12 w-12 max-h-12 max-w-12 shrink-0 rounded-md bg-[#f4f5f8] object-cover">
                                            @else
                                                <span
                                                    class="grid size-12 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                                                    <x-icon name="package" class="size-5" />
                                                </span>
                                            @endif
                                            <span class="min-w-0">
                                                <a href="{{ route('listings.show', $listing) }}"
                                                    class="block truncate font-medium text-[#0e1a4a] hover:underline">{{ $listing->item_name }}</a>
                                                <span class="mt-0.5 block text-xs text-[#5b6478]">{{ $price }}</span>
                                            </span>
                                        </div>
                                    </th>
                                    <td class="whitespace-nowrap px-3 py-3 text-[#0e1a4a] lg:px-4">
                                        {{ $listing->category->category_name }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-[#0e1a4a] lg:px-4">
                                        {{ $listing->listingType->type_name }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 lg:px-4">
                                        @if ($listing->availability === 'Booked')
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-[#e8edff] px-2.5 py-1 text-xs font-medium text-[#2146d0]">
                                                <span class="size-1.5 rounded-full bg-current"></span>Booked
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-[#e4f4ec] px-2.5 py-1 text-xs font-medium text-[#12734c]">
                                                <span class="size-1.5 rounded-full bg-current"></span>Available
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 lg:px-4">
                                        @if ($listing->listing_status === 'Draft')
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-[#fff3df] px-2.5 py-1 text-xs font-medium text-[#8a5700]">
                                                <span class="size-1.5 rounded-full bg-current"></span>Draft
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-[#e4f4ec] px-2.5 py-1 text-xs font-medium text-[#12734c]">
                                                <span class="size-1.5 rounded-full bg-current"></span>Published
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 lg:px-4">
                                        <div class="flex items-center justify-end gap-1.5 lg:gap-2">
                                            <a href="{{ route('listings.show', $listing) }}"
                                                class="inline-flex items-center gap-1.5 px-1 text-sm font-medium text-[#0e1a4a] hover:text-[#2146d0]">
                                                <svg class="size-4" viewBox="0 0 16 16" fill="none"
                                                    stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                                                    <path d="M1.5 8s2.3-4 6.5-4 6.5 4 6.5 4-2.3 4-6.5 4-6.5-4-6.5-4Z" />
                                                    <circle cx="8" cy="8" r="1.7" />
                                                </svg>
                                                View
                                            </a>
                                            <a href="{{ route('listings.edit', $listing) }}"
                                                class="inline-flex items-center gap-1.5 rounded-md border border-[#e2e5ee] px-2 py-1.5 text-sm font-medium text-[#0e1a4a] hover:bg-[#f4f5f8] lg:px-3">
                                                <svg class="size-4" viewBox="0 0 16 16" fill="none"
                                                    stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                                                    <path d="m10.8 2.2 3 3M2 14l3.2-.7L14 4.5a1.4 1.4 0 0 0-2-2l-8.8 8.8L2 14Z" />
                                                </svg>
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('listings.destroy', $listing) }}"
                                                onsubmit="return confirm('Remove this listing?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Remove listing"
                                                    aria-label="Remove {{ $listing->item_name }}"
                                                    class="grid size-8 place-items-center rounded-md text-[#8e4b4b] opacity-0 transition-opacity hover:bg-[#fbecea] focus-visible:opacity-100 group-hover:opacity-100 group-focus-within:opacity-100">
                                                    <svg class="size-4" viewBox="0 0 16 16" fill="none"
                                                        stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                                                        <path d="M2.5 4.5h11M6 4.5V3h4v1.5m-6 0 .6 9h6.8l.6-9" />
                                                        <path d="M6.5 7v4M9.5 7v4" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        @endif
    </div>
</x-layouts.app>
