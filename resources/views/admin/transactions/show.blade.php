<x-layouts.app title="Transaction Detail - Circlo">
    <a href="{{ route('admin.transactions.index') }}" class="text-sm text-slate-500 hover:text-slate-800">&larr; Back to
        Transactions</a>

    @php
        $sr = $transaction->sharingRequest;
        $listing = $sr->itemListing;
        $return = $transaction->itemReturn;
    @endphp

    <div class="flex flex-wrap items-center gap-3 mt-2 mb-6">
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Transaction Detail</h1>
        <x-status-badge :status="$transaction->status" />
    </div>

    <div class="grid gap-6 md:grid-cols-2 max-w-6xl">
        <div class="bg-white rounded-xl shadow p-6 h-fit">
            <h2 class="font-semibold mb-3">Item and people</h2>
            <div class="text-sm divide-y">
                <div class="flex justify-between py-2"><span
                        class="text-slate-500">Item</span><span>{{ $listing->item_name }}</span></div>
                <div class="flex justify-between py-2"><span
                        class="text-slate-500">Category</span><span>{{ $listing->category->category_name }}</span></div>
                <div class="flex justify-between py-2"><span class="text-slate-500">Owner</span><span
                        class="text-right">{{ $listing->owner->name }}<br><span
                            class="text-xs text-slate-500">{{ $listing->owner->email }}</span></span></div>
                <div class="flex justify-between py-2"><span class="text-slate-500">Borrower</span><span
                        class="text-right">{{ $sr->requester->name }}<br><span
                            class="text-xs text-slate-500">{{ $sr->requester->email }}</span></span></div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow p-6 h-fit">
            <h2 class="font-semibold mb-3">Request and return</h2>
            <div class="text-sm divide-y">
                <div class="flex justify-between py-2"><span class="text-slate-500">Request</span><x-status-badge
                        :status="$sr->status" /></div>
                <div class="flex justify-between py-2"><span
                        class="text-slate-500">Period</span><span>{{ $transaction->start_date->format('j M Y') }} -
                        {{ $transaction->end_date->format('j M Y') }}</span></div>
                <div class="flex justify-between py-2"><span class="text-slate-500">Total</span>
                    <span>{{ $transaction->total_price > 0 ? 'Rp ' . number_format($transaction->total_price, 0, ',', '.') : 'Free' }}</span>
                </div>
                <div class="flex justify-between py-2"><span class="text-slate-500">Return status</span>
                    <span>{{ $return ? $return->status : 'Not returned' }}</span>
                </div>
                @if ($return)
                    <div class="flex justify-between py-2"><span class="text-slate-500">Returned on</span>
                        <span>{{ $return->return_date->format('j M Y') }}{{ $return->is_late ? ' (late)' : '' }}</span>
                    </div>
                @endif
                @if ($sr->note)
                    <div class="py-2"><span class="text-slate-500">Note from the borrower</span>
                        <p class="mt-1 whitespace-pre-line">{{ $sr->note }}</p>
                    </div>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-4">Monitoring is read-only. Problems are handled through reports.</p>
        </div>
    </div>
</x-layouts.app>
