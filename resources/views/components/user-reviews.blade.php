@props(['user'])
@php
    $base = \App\Models\Review::where('review_type', 'user')->where('reviewed_account_id', $user->id);
    $count = (clone $base)->count();
    $avg = $count ? (clone $base)->avg('rating') : null;
    $reviews = (clone $base)->with('author:id,name')->latest()->limit(10)->get();
@endphp
<div class="mt-8 w-full max-w-5xl">
    <h2 class="font-semibold mb-3">
        Reviews from other students
        @if ($count)
            <span class="text-amber-500">&#9733; {{ number_format($avg, 1) }}</span>
            <span class="text-sm font-normal text-slate-500">({{ $count }})</span>
        @endif
    </h2>

    @forelse ($reviews as $r)
        <div class="bg-white rounded-xl shadow p-4 mb-3 text-sm">
            <div class="flex items-center justify-between">
                <span class="font-medium">{{ $r->author->name }}</span>
                <span class="text-slate-500">{{ $r->created_at->format('j M Y') }}</span>
            </div>
            <p class="text-amber-500">{{ str_repeat('★', $r->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $r->rating) }}</span></p>
            @if ($r->review_text)
                <p class="text-slate-700 whitespace-pre-line mt-1">{{ $r->review_text }}</p>
            @endif
        </div>
    @empty
        <p class="text-sm text-slate-500">No reviews yet.</p>
    @endforelse
</div>
