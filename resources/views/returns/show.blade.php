<x-layouts.app title="Return Confirmation - Circlo">
    <a href="{{ route('transactions.show', $transaction) }}" class="text-sm text-slate-500 hover:text-slate-800">&larr;
        Back to transaction</a>

    <div class="flex flex-wrap items-center gap-3 mt-2 mb-6">
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Return Confirmation</h1>
        <x-status-badge :status="$itemReturn->status === 'Confirmed' ? 'Completed' : 'Pending'" />
    </div>

    {{-- UI-15 Return Confirmation Page (owner) --}}
    <div class="grid gap-6 md:grid-cols-2 max-w-5xl">
        <div class="bg-white rounded-xl shadow p-6 h-fit">
            <div class="flex items-center gap-4">
                @if ($listing->photos->first())
                    <img src="{{ route('photos.show', $listing->photos->first()->id) }}" alt="{{ $listing->item_name }}"
                        class="w-20 h-20 rounded-lg object-cover">
                @else
                    <div class="w-20 h-20 rounded-lg bg-slate-200"></div>
                @endif
                <div class="min-w-0">
                    <p class="font-semibold">{{ $listing->item_name }}</p>
                    <p class="text-sm text-slate-500">Borrowed by {{ $sr->requester->name }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow p-6 h-fit">
            <div class="text-sm divide-y mb-4">
                <div class="flex justify-between py-2"><span class="text-slate-500">Due
                        date</span><span>{{ $transaction->end_date->format('j M Y') }}</span></div>
                <div class="flex justify-between py-2"><span class="text-slate-500">Marked as returned
                        on</span><span>{{ $itemReturn->return_date->format('j M Y') }}</span></div>
                <div class="flex justify-between py-2"><span class="text-slate-500">Return
                        status</span><span>{{ $itemReturn->status }}</span></div>
            </div>

            @if ($itemReturn->is_late)
                <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700 mb-4">This item was
                    returned after the due date.</div>
            @endif

            @if ($itemReturn->status === 'Awaiting Confirmation')
                <p class="text-sm text-slate-600 mb-4">Check that you received the item in the agreed condition, then
                    confirm.</p>

                <form method="POST" action="{{ route('returns.confirm', $transaction) }}"
                    onsubmit="return confirm('Confirm that you received the item?')">
                    @csrf
                    <x-button type="submit" class="w-full">Confirm Return</x-button>
                </form>

                <p class="text-xs text-slate-500 mt-3">
                    If the item has not arrived or is not in the agreed condition, do not confirm. The return stays
                    unconfirmed until the issue is resolved.
                </p>
            @else
                <p class="text-sm text-slate-600">You confirmed this return
                    @if ($itemReturn->confirmed_at)
                        on {{ $itemReturn->confirmed_at->format('j M Y') }}
                    @endif.
                </p>
            @endif
        </div>
    </div>
</x-layouts.app>
