@props(['user', 'title' => 'Reviews from other students'])
@php
    $base = \App\Models\Review::where('review_type', 'user')->where('reviewed_account_id', $user->id);
    $count = (clone $base)->count();
    $avg = $count ? (clone $base)->avg('rating') : null;
    $avgComm = (clone $base)->whereNotNull('communication_rating')->avg('communication_rating');
    $avgPunct = (clone $base)->whereNotNull('punctuality_rating')->avg('punctuality_rating');
    $avgCond = (clone $base)->whereNotNull('returned_condition_rating')->avg('returned_condition_rating');
    $condCount = (clone $base)->whereNotNull('returned_condition_rating')->count();
    $reviews = (clone $base)->with('author:id,name')->latest()->limit(10)->get();
    $condLabels = [5 => 'Like before', 4 => 'Minor wear', 3 => 'Noticeable wear', 2 => 'Damaged', 1 => 'Badly damaged'];
@endphp
<div class="mt-8 w-full max-w-5xl">
    <h2 class="font-semibold mb-3">
        {{ $title }}
        @if ($count)
            <span class="text-amber-500">&#9733; {{ number_format($avg, 1) }}</span>
            <span class="text-sm font-normal text-slate-500">({{ $count }}
                {{ Str::plural('review', $count) }})</span>
        @endif
    </h2>

    @if ($count)
        <div class="grid gap-3 grid-cols-2 md:grid-cols-4 mb-4">
            <div class="bg-white rounded-xl shadow p-3">
                <p class="text-xs text-slate-500">Overall</p>
                <p class="text-lg font-bold">{{ number_format($avg, 1) }}<span class="text-sm font-normal text-slate-500">
                        / 5</span></p>
            </div>
            <div class="bg-white rounded-xl shadow p-3">
                <p class="text-xs text-slate-500">Communication</p>
                <p class="text-lg font-bold">{{ $avgComm ? number_format($avgComm, 1) : '-' }}</p>
            </div>
            <div class="bg-white rounded-xl shadow p-3">
                <p class="text-xs text-slate-500">Punctuality</p>
                <p class="text-lg font-bold">{{ $avgPunct ? number_format($avgPunct, 1) : '-' }}</p>
            </div>
            <div class="bg-white rounded-xl shadow p-3">
                <p class="text-xs text-slate-500">Item condition on return</p>
                <p class="text-lg font-bold">{{ $avgCond ? number_format($avgCond, 1) : '-' }}
                    @if ($condCount)
                        <span class="text-xs font-normal text-slate-500">({{ $condCount }})</span>
                    @endif
                </p>
            </div>
        </div>
    @endif

    @forelse ($reviews as $r)
        <div class="bg-white rounded-xl shadow p-4 mb-3 text-sm">
            <div class="flex items-center justify-between">
                <span class="font-medium">{{ $r->author->name }}</span>
                <span class="text-slate-500">{{ $r->created_at->format('j M Y') }}</span>
            </div>
            <p class="text-amber-500">{{ str_repeat('★', $r->rating) }}<span
                    class="text-slate-300">{{ str_repeat('★', 5 - $r->rating) }}</span></p>
            @if ($r->returned_condition_rating)
                <p class="text-slate-600 mt-1">Item returned in condition: {{ $r->returned_condition_rating }}/5
                    ({{ $condLabels[$r->returned_condition_rating] ?? '' }})
                </p>
            @endif
            @if ($r->review_text)
                <p class="text-slate-700 whitespace-pre-line mt-1">{{ $r->review_text }}</p>
            @endif
        </div>
    @empty
        <p class="text-sm text-slate-500">No reviews yet.</p>
    @endforelse
</div>
