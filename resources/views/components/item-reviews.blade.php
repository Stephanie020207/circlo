@props(['reviews', 'reviewCount', 'reviewAverage'])

<section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5" aria-labelledby="item-reviews-title">
    <div class="flex items-center justify-between gap-3">
        <h2 id="item-reviews-title" class="text-sm font-semibold text-[#0e1a4a]">Item reviews</h2>
        @if ($reviewCount > 0)
            <span class="text-xs text-[#5b6478]">
                <span class="text-[#d9981e]" aria-hidden="true">★</span>
                {{ number_format((float) $reviewAverage, 1) }} ({{ $reviewCount }})
            </span>
        @endif
    </div>

    @if ($reviewCount > 0)
        <ul class="mt-3 divide-y divide-[#e2e5ee]">
            @foreach ($reviews as $review)
                <li class="py-3 first:pt-0 last:pb-0">
                    <div class="flex items-center justify-between gap-3 text-xs">
                        <span class="font-medium text-[#0e1a4a]">{{ $review->author->name }}</span>
                        <time class="shrink-0 text-[#687287]"
                            datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('j M Y') }}</time>
                    </div>
                    <p class="mt-1 text-sm text-[#d9981e]" role="img"
                        aria-label="{{ $review->rating }} out of 5 stars">
                        {{ str_repeat('★', $review->rating) }}<span
                            class="text-[#d3d8ea]">{{ str_repeat('★', 5 - $review->rating) }}</span>
                    </p>
                    @if ($review->review_text)
                        <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-[#5b6478]">
                            {{ $review->review_text }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <p class="mt-3 text-xs leading-relaxed text-[#687287]">
            No reviews yet. Borrowers can review this item after the owner confirms its return.
        </p>
    @endif
</section>
