<x-layouts.app title="Listings - Circlo">
    <div class="mx-auto max-w-[1400px]">
        <header class="mb-7">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Listings</h1>
            <p class="mt-2 text-sm text-[#5b6478] sm:text-base">
                Every item students have listed, including removed ones.
            </p>
        </header>

        <form method="GET" action="{{ route('admin.listings.index') }}"
            class="mb-5 flex flex-col gap-3 sm:flex-row">
            <label class="sr-only" for="listing-search">Search listings</label>
            <input id="listing-search" name="q" value="{{ $q }}" type="search"
                placeholder="Search by item or owner"
                class="min-w-0 flex-1 rounded-md border border-[#d9deeb] bg-white px-3 py-2 text-sm text-[#0e1a4a] placeholder:text-[#8790a3] focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">
            <label class="sr-only" for="listing-status">Filter by status</label>
            <select id="listing-status" name="status"
                class="rounded-md border border-[#d9deeb] bg-white px-3 py-2 text-sm text-[#0e1a4a] focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">
                <option value="">All statuses</option>
                @foreach (['Published', 'Removed'] as $listingStatus)
                    <option value="{{ $listingStatus }}" @selected($status === $listingStatus)>{{ $listingStatus }}</option>
                @endforeach
            </select>
            <button type="submit"
                class="rounded-md bg-[#2146d0] px-4 py-2 text-sm font-medium text-white hover:bg-[#1b3db7]">
                Search
            </button>
        </form>

        <section class="overflow-hidden rounded-xl border border-[#e2e5ee] bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-[#fafbfc] text-[#5b6478]">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium sm:px-5">Item</th>
                            <th scope="col" class="px-4 py-3 font-medium">Owner</th>
                            <th scope="col" class="px-4 py-3 font-medium">Category</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium sm:px-5">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7eaf1]">
                        @forelse ($listings as $listing)
                            @php
                                $removeWarning = (int) $listing->active_count > 0
                                    ? '"'.$listing->item_name.'" is in an active transaction. Remove it anyway? The transaction is not changed.'
                                    : 'Remove "'.$listing->item_name.'"?';
                            @endphp
                            <tr>
                                <td class="px-4 py-3 sm:px-5">
                                    <div class="flex min-w-48 items-center gap-3">
                                        @if ($listing->photos->first())
                                            <img src="{{ route('photos.show', $listing->photos->first()->id) }}"
                                                alt="{{ $listing->item_name }}"
                                                class="size-9 shrink-0 rounded-md bg-[#edf0f5] object-cover">
                                        @else
                                            <span class="size-9 shrink-0 rounded-md bg-[#edf0f5]"
                                                aria-hidden="true"></span>
                                        @endif
                                        <span class="font-medium text-[#0e1a4a]">{{ $listing->item_name }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-[#5b6478]">{{ $listing->owner->name }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-[#5b6478]">
                                    {{ $listing->category->category_name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-status-badge :status="$listing->listing_status" compact />
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right sm:px-5">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.listings.show', $listing) }}"
                                            class="inline-flex h-8 items-center justify-center px-2 text-sm font-medium text-[#0e1a4a] hover:underline">
                                            View
                                        </a>
                                        @if ($listing->listing_status === 'Removed')
                                            <span class="text-xs font-medium text-[#8790a3]">Removed</span>
                                        @else
                                            <form method="POST"
                                                action="{{ route('admin.listings.remove', $listing) }}"
                                                onsubmit="return confirm(@js($removeWarning))">
                                                @csrf
                                                <button type="submit"
                                                    class="inline-flex h-8 min-w-[75px] items-center justify-center rounded-md border border-[#f1bfbb] bg-white px-3 text-sm font-medium text-[#d8312a] hover:bg-[#fff7f6]">
                                                    Remove
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <p class="font-medium text-[#0e1a4a]">No listings found</p>
                                    <p class="mt-1 text-sm text-[#697287]">Try changing the search or status filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($listings->hasPages())
                <div class="border-t border-[#e7eaf1] px-4 py-3 sm:px-5">
                    {{ $listings->links() }}
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
