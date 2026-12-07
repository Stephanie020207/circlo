<x-layouts.app title="Admin Dashboard - Circlo">
    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Dashboard</h1>
    <p class="text-slate-500 mb-6">Platform overview</p>

    {{-- UI-18 Admin Dashboard Page --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 max-w-6xl">
        <a href="{{ route('admin.accounts.index') }}" class="bg-white rounded-xl shadow p-5 hover:shadow-md">
            <p class="text-sm text-slate-500">Active students</p>
            <p class="text-3xl font-bold mt-1">{{ number_format($stats['students']) }}</p>
        </a>
        <a href="{{ route('admin.listings.index') }}" class="bg-white rounded-xl shadow p-5 hover:shadow-md">
            <p class="text-sm text-slate-500">Published items</p>
            <p class="text-3xl font-bold mt-1">{{ number_format($stats['items']) }}</p>
        </a>
        <a href="{{ route('admin.transactions.index', ['status' => 'Active']) }}"
            class="bg-white rounded-xl shadow p-5 hover:shadow-md">
            <p class="text-sm text-slate-500">Active transactions</p>
            <p class="text-3xl font-bold mt-1">{{ number_format($stats['active_transactions']) }}</p>
        </a>
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-slate-500">Pending reports</p>
            <p class="text-3xl font-bold mt-1">
                {{ $stats['pending_reports'] === null ? '-' : number_format($stats['pending_reports']) }}</p>
        </div>
    </div>

    <div class="mt-8 max-w-6xl">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-semibold">Recent transactions</h2>
            <a href="{{ route('admin.transactions.index') }}" class="text-sm text-blue-600 hover:underline">View all</a>
        </div>

        @forelse ($recent as $t)
            @php $sr = $t->sharingRequest; @endphp
            <a href="{{ route('admin.transactions.show', $t) }}"
                class="bg-white rounded-xl shadow p-4 mb-3 flex items-center gap-4 hover:shadow-md">
                <div class="flex-1 min-w-0">
                    <p class="font-semibold">{{ $sr->itemListing->item_name }}</p>
                    <p class="text-sm text-slate-500">{{ $sr->itemListing->owner->name }} &rarr;
                        {{ $sr->requester->name }}
                        &middot; {{ $t->start_date->format('j M') }} - {{ $t->end_date->format('j M Y') }}</p>
                </div>
                <x-status-badge :status="$t->status" />
            </a>
        @empty
            <div class="bg-white rounded-xl shadow p-8 text-center text-slate-500">No transactions yet.</div>
        @endforelse
    </div>
</x-layouts.app>
