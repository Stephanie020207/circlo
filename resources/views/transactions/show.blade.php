<x-layouts.app title="{{ $transaction->status === 'Active' ? 'Active Transaction' : 'Transaction Detail' }} - Circlo">
    <a href="{{ route('transactions.index', ['tab' => strtolower($transaction->status)]) }}"
        class="text-sm text-slate-500 hover:text-slate-800">&larr; Back to My Transactions</a>

    <div class="flex flex-wrap items-center gap-3 mt-2 mb-6">
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">
            {{ $transaction->status === 'Active' ? 'Active Transaction' : 'Transaction Detail' }}</h1>
        <x-status-badge :status="$transaction->status" />
    </div>

    {{-- UI-14 Active Transaction Page --}}
    <div class="grid gap-6 md:grid-cols-2 max-w-5xl">
        <div class="bg-white rounded-xl shadow p-6 h-fit">
            <div class="flex items-center gap-4 mb-4">
                @if ($listing->photos->first())
                    <img src="{{ route('photos.show', $listing->photos->first()->id) }}" alt="{{ $listing->item_name }}"
                        class="w-20 h-20 rounded-lg object-cover">
                @else
                    <div class="w-20 h-20 rounded-lg bg-slate-200"></div>
                @endif
                <div class="min-w-0">
                    <p class="font-semibold">{{ $listing->item_name }}</p>
                    <p class="text-sm text-slate-500">{{ $listing->category->category_name }}</p>
                </div>
            </div>

            <div class="text-sm divide-y">
                <div class="flex justify-between py-2"><span
                        class="text-slate-500">Owner</span><span>{{ $listing->owner->name }}</span></div>
                <div class="flex justify-between py-2"><span
                        class="text-slate-500">Borrower</span><span>{{ $sr->requester->name }}</span></div>
                <div class="flex justify-between py-2"><span class="text-slate-500">Your
                        role</span><span>{{ $isBorrower ? 'Borrower' : 'Owner' }}</span></div>
                <div class="flex justify-between py-2"><span
                        class="text-slate-500">Pickup</span><span>{{ $listing->pickup_location }}</span></div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow p-6 h-fit">
            <h2 class="font-semibold mb-3">Borrowing period</h2>
            <div class="text-sm divide-y mb-4">
                <div class="flex justify-between py-2"><span class="text-slate-500">Start
                        date</span><span>{{ $transaction->start_date->format('j M Y') }}</span></div>
                <div class="flex justify-between py-2"><span class="text-slate-500">Return
                        date</span><span>{{ $transaction->end_date->format('j M Y') }}</span></div>
                <div class="flex justify-between py-2"><span class="text-slate-500">Total</span>
                    <span>{{ $transaction->total_price > 0 ? 'Rp ' . number_format($transaction->total_price, 0, ',', '.') : 'Free' }}</span>
                </div>
                @if ($transaction->itemReturn)
                    <div class="flex justify-between py-2"><span class="text-slate-500">Returned on</span>
                        <span>{{ $transaction->itemReturn->return_date->format('j M Y') }}{{ $transaction->itemReturn->is_late ? ' (late)' : '' }}</span>
                    </div>
                @endif
            </div>

            {{-- remaining time / overdue warning --}}
            @if ($transaction->status === 'Active' && !$transaction->itemReturn)
                @if ($daysLeft < 0)
                    <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700 mb-4">
                        Overdue by {{ abs($daysLeft) }} {{ Str::plural('day', abs($daysLeft)) }}. Please return the
                        item as soon as possible.
                    </div>
                @elseif ($daysLeft === 0)
                    <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-sm text-amber-800 mb-4">The item
                        is due today.</div>
                @else
                    <div class="rounded-lg bg-slate-50 p-3 text-sm text-slate-700 mb-4">{{ $daysLeft }}
                        {{ Str::plural('day', $daysLeft) }} left until the return date.</div>
                @endif
            @endif

            {{-- actions by role and return status --}}
            @if ($transaction->status === 'Completed')
                <p class="text-sm text-slate-600">
                    This transaction was completed
                    @if ($transaction->completed_at)
                        on {{ $transaction->completed_at->format('j M Y') }}
                    @endif.
                </p>
                @php
                    $reviewed = $transaction->reviews->where('author_id', auth()->id())->pluck('review_type')->all();
                    $reviewable = $isBorrower ? ['item', 'user'] : ['user'];
                @endphp
                @if (count(array_diff($reviewable, $reviewed)) > 0)
                    <a href="{{ route('reviews.create', $transaction) }}" class="block mt-4"><x-button
                            class="w-full">Rate &amp; Review</x-button></a>
                @else
                    <p class="text-sm text-slate-500 mt-3">You have reviewed this transaction.</p>
                @endif
            @elseif ($transaction->itemReturn)
                @if ($isOwner)
                    <p class="text-sm text-slate-600 mb-3">The borrower marked this item as returned. Check the item,
                        then confirm.</p>
                    <a href="{{ route('returns.show', $transaction) }}"><x-button class="w-full">Review
                            return</x-button></a>
                @else
                    <p class="text-sm text-slate-600">You marked this item as returned. Waiting for the owner to
                        confirm.</p>
                @endif
            @elseif ($isBorrower)
                <form method="POST" action="{{ route('returns.store', $transaction) }}"
                    onsubmit="return confirm('Mark this item as returned?')">
                    @csrf
                    <x-button type="submit" class="w-full">Return Item</x-button>
                </form>
            @else
                <p class="text-sm text-slate-600">The borrower has not returned the item yet.</p>
            @endif
        </div>
    </div>
    @if ($isOwner)
        @php
            $blocked = \App\Models\BorrowerBlacklist::where('owner_id', auth()->id())
                ->where('blocked_user_id', $sr->requester_id)
                ->exists();
        @endphp
        <div class="mt-6 max-w-5xl bg-white rounded-xl shadow p-5 text-sm">
            @if ($blocked)
                <p class="text-slate-600 mb-3">You blacklisted {{ $sr->requester->name }}.</p>
                <form method="POST" action="{{ route('blacklist.destroy', $sr->requester_id) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg px-3 py-2 border hover:bg-slate-50">Remove from
                        blacklist</button>
                </form>
            @else
                <p class="text-slate-600 mb-3">Had a bad experience? Blacklist {{ $sr->requester->name }} so they
                    cannot request your items again.</p>
                <form method="POST" action="{{ route('blacklist.store', $sr->requester_id) }}"
                    onsubmit="return confirm(@js('Blacklist ' . $sr->requester->name . '?'))">
                    @csrf
                    <x-input label="Reason (optional)" name="reason" />
                    <button type="submit"
                        class="rounded-lg px-3 py-2 bg-red-100 text-red-700 hover:bg-red-200">Blacklist
                        borrower</button>
                </form>
            @endif
        </div>
    @endif
</x-layouts.app>
