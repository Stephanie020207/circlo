@props(['listing'])
@php
    $photo = $listing->photos->first();
    $booked = $listing->availability === 'Booked';
@endphp
<a href="{{ route('explore.show', $listing) }}"
    class="group block overflow-hidden rounded-[10px] border border-[#e2e5ee] bg-white transition-colors hover:border-[#c9cfe4] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2146d0]">
    <div class="aspect-[4/3] bg-[#d3d8ea]">
        @if ($photo)
            <img src="{{ route('photos.show', $photo->id) }}" alt="{{ $listing->item_name }}"
                class="size-full object-cover">
        @endif
    </div>
    <div class="p-4">
        <h3 class="font-semibold text-[#0e1a4a]">{{ $listing->item_name }}</h3>
        <p class="mt-1 text-sm text-[#5b6478]">{{ $listing->category->category_name }} &middot;
            {{ $listing->listingType->type_name }}</p>
        <div class="mt-4 flex items-center justify-between gap-3">
            <p class="font-semibold tabular-nums text-[#0e1a4a]">
                {{ $listing->price_per_day > 0 ? 'Rp ' . number_format($listing->price_per_day, 0, ',', '.') . ' / day' : 'Free' }}
            </p>
            @if ($booked)
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#fdf3df] px-2.5 py-1 text-xs font-medium text-[#8a5700]">
                    <span class="size-1.5 rounded-full bg-current"></span>Booked
                </span>
            @else
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#e4f4ec] px-2.5 py-1 text-xs font-medium text-[#12734c]">
                    <span class="size-1.5 rounded-full bg-current"></span>Available
                </span>
            @endif
        </div>
    </div>
</a>
