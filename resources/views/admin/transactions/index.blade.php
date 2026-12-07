<x-layouts.app title="Transactions - Circlo">
    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Transactions</h1>
    <p class="text-slate-500 mb-4">{{ $transactions->total() }} {{ Str::plural('transaction', $transactions->total()) }}
    </p>

    {{-- UI-24 Transaction Monitoring Page (read-only) --}}
    <form method="GET" action="{{ route('admin.transactions.index') }}"
        class="flex flex-col gap-3 sm:flex-row mb-6 max-w-6xl">
        <input name="q" value="{{ $q }}" placeholder="Search by item, owner, or borrower..."
            class="flex-1 border border-slate-300 rounded-lg px-3 py-2 bg-white">
        <select name="status" class="border border-slate-300 rounded-lg px-3 py-2 bg-white">
            <option value="">All statuses</option>
            <option value="Active" @selected($status === 'Active')>Active</option>
            <option value="Completed" @selected($status === 'Completed')>Completed</option>
        </select>
        <x-button type="submit">Apply</x-button>
        <a href="{{ route('admin.transactions.index') }}"
            class="px-4 py-2 border rounded-lg text-center hover:bg-slate-50">Clear</a>
    </form>

    <div class="max-w-6xl">
        @forelse ($transactions as $t)
            @php $sr = $t->sharingRequest; @endphp
            <a href="{{ route('admin.transactions.show', $t) }}"
                class="bg-white rounded-xl shadow p-4 mb-3 flex flex-col gap-2 md:flex-row md:items-center hover:shadow-md">
                <div class="flex-1 min-w-0">
                    <p class="font-semibold">{{ $sr->itemListing->item_name }}</p>
                    <p class="text-sm text-slate-500">Owner {{ $sr->itemListing->owner->name }} &middot; Borrower
                        {{ $sr->requester->name }}</p>
                    <p class="text-xs text-slate-500">{{ $t->start_date->format('j M Y') }} -
                        {{ $t->end_date->format('j M Y') }}</p>
                </div>
                @if ($t->status === 'Active' && $t->itemReturn && $t->itemReturn->status === 'Awaiting Confirmation')
                    <span class="text-xs rounded-full bg-amber-100 text-amber-800 px-3 py-1 shrink-0">Return awaiting
                        confirmation</span>
                @endif
                <x-status-badge :status="$t->status" />
            </a>
        @empty
            <div class="bg-white rounded-xl shadow p-8 text-center text-slate-500">
                {{ $q !== '' || $status ? 'No transactions found. Try a different status or keyword.' : 'There are no transactions yet.' }}
            </div>
        @endforelse

        <div class="mt-6">{{ $transactions->links() }}</div>
    </div>
</x-layouts.app>
