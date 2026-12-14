<x-layouts.app title="Home - Circlo">
    <div class="max-w-[1100px]">
        <p class="text-sm text-[#5b6478]">{{ now()->format('l, j M Y') }}</p>

        <div class="mt-1 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <h1 class="text-3xl font-semibold leading-tight sm:text-[2.6rem]">Hi {{ $firstName }}, what do you need
                this week?</h1>
            <a href="{{ route('explore.index') }}"
                class="inline-flex w-fit shrink-0 items-center gap-2 rounded-md bg-[#2146d0] px-5 py-3 text-[15px] font-medium text-white hover:bg-[#1b3bb5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2146d0]">
                Explore now <x-icon name="arrow-right" class="size-4" />
            </a>
        </div>

        {{-- Needs your attention: only when there is something --}}
        @if ($attention->isNotEmpty())
            <section class="mt-10" aria-labelledby="attention-heading">
                <h2 id="attention-heading" class="text-lg font-semibold">Needs your attention</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($attention as $a)
                        <x-attention-card :tone="$a['tone']" :icon="$a['icon']" :title="$a['title']" :text="$a['text']"
                            :href="$a['href']" :action="$a['action']" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Browse by category --}}
        <section class="mt-12" aria-labelledby="category-heading">
            <h2 id="category-heading" class="text-lg font-semibold">Browse by category</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                @forelse ($categories as $c)
                    <a href="{{ route('explore.index', ['category_id' => $c->id]) }}"
                        class="rounded-md border border-[#e2e5ee] bg-white px-4 py-2 text-sm font-medium hover:border-[#c9cfe4]">
                        {{ $c->category_name }} <span
                            class="ml-1 font-normal text-[#5b6478]">{{ $counts[$c->id] ?? 0 }}</span>
                    </a>
                @empty
                    <p class="text-sm text-[#5b6478]">No categories yet.</p>
                @endforelse
            </div>
        </section>

        {{-- Newly available --}}
        <section class="mt-12" aria-labelledby="new-heading">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 id="new-heading" class="text-lg font-semibold">Newly available</h2>
                    <p class="mt-1 text-sm text-[#5b6478]">The six most recent listings you can request now.</p>
                </div>
                <a href="{{ route('explore.index') }}"
                    class="shrink-0 text-sm font-medium text-[#2146d0] hover:underline">See all items</a>
            </div>

            @if ($listings->isEmpty())
                <div class="mt-5 rounded-[10px] border border-[#e2e5ee] bg-white p-8 text-center text-[#5b6478]">
                    No items are available to request yet. Add one of your own from <a
                        href="{{ route('listings.create') }}" class="font-medium text-[#2146d0] hover:underline">Add
                        item</a>.
                </div>
            @else
                <div class="mt-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($listings as $listing)
                        <x-listing-card :listing="$listing" />
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
