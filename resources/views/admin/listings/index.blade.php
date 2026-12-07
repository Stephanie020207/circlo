<x-layouts.app title="Listings - Circlo">
    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Item Listings</h1>
    <p class="text-slate-500 mb-4">{{ $listings->total() }} {{ Str::plural('listing', $listings->total()) }}</p>

    {{-- UI-22 Listing Management Page --}}
    <form method="GET" action="{{ route('admin.listings.index') }}"
        class="flex flex-col gap-3 sm:flex-row mb-6 max-w-6xl">
        <input name="q" value="{{ $q }}" placeholder="Search by item name..."
            class="flex-1 border border-slate-300 rounded-lg px-3 py-2 bg-white">
        <select name="status" class="border border-slate-300 rounded-lg px-3 py-2 bg-white">
            <option value="">All statuses</option>
            <option value="Published" @selected($status === 'Published')>Published</option>
            <option value="Removed" @selected($status === 'Removed')>Removed</option>
        </select>
        <x-button type="submit">Apply</x-button>
        <a href="{{ route('admin.listings.index') }}"
            class="px-4 py-2 border rounded-lg text-center hover:bg-slate-50">Clear</a>
    </form>

    <div class="max-w-6xl">
        @forelse ($listings as $l)
            @php
                $msg =
                    (int) $l->active_count > 0
                        ? '"' .
                            $l->item_name .
                            '" is in an active transaction. Remove it anyway? The transaction is not changed.'
                        : 'Remove "' . $l->item_name . '"?';
            @endphp
            <div class="bg-white rounded-xl shadow p-4 mb-3 flex flex-col gap-3 md:flex-row md:items-center">
                <div class="flex items-center gap-4 flex-1 min-w-0">
                    @if ($l->photos->first())
                        <img src="{{ route('photos.show', $l->photos->first()->id) }}" alt="{{ $l->item_name }}"
                            class="w-16 h-16 rounded-lg object-cover">
                    @else
                        <div class="w-16 h-16 rounded-lg bg-slate-200"></div>
                    @endif
                    <div class="min-w-0">
                        <p class="font-semibold">{{ $l->item_name }}</p>
                        <p class="text-sm text-slate-500">Owner {{ $l->owner->name }} &middot;
                            {{ $l->category->category_name }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $l->price_per_day > 0 ? 'Rp ' . number_format($l->price_per_day, 0, ',', '.') . ' / day' : 'Free' }}
                            &middot; {{ $l->availability }}
                        </p>
                    </div>
                </div>

                <x-status-badge :status="$l->listing_status" />

                @if ($l->listing_status !== 'Removed')
                    <form method="POST" action="{{ route('admin.listings.remove', $l) }}"
                        onsubmit="return confirm(@js($msg))">
                        @csrf
                        <button type="submit"
                            class="text-sm rounded-lg px-3 py-1 bg-red-100 text-red-700 hover:bg-red-200">Remove</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-xl shadow p-8 text-center text-slate-500">
                {{ $q !== '' || $status ? 'No listings found. Try a different keyword or status.' : 'There are no item listings yet.' }}
            </div>
        @endforelse

        <div class="mt-6">{{ $listings->links() }}</div>
    </div>
</x-layouts.app>
