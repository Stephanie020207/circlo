<x-layouts.app title="Blocked Borrowers - Circlo">
    <a href="{{ route('requests.index') }}" class="text-sm text-slate-500 hover:text-slate-800">&larr; Back to Incoming
        Requests</a>
    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight mt-2">Blocked Borrowers</h1>
    <p class="text-slate-500 mb-6">Students on this list cannot request your items. Only you can see it.</p>

    <div class="max-w-5xl">
        @forelse ($blocked as $b)
            <div class="bg-white rounded-xl shadow p-4 mb-3 flex flex-col gap-3 md:flex-row md:items-center">
                <div class="flex-1 min-w-0">
                    <p class="font-semibold">{{ $b->blockedUser->name }}</p>
                    <p class="text-sm text-slate-500">{{ $b->blockedUser->student_id }} &middot; blocked
                        {{ $b->created_at->format('j M Y') }}</p>
                    @if ($b->reason)
                        <p class="text-sm text-slate-600">Reason: {{ $b->reason }}</p>
                    @endif
                </div>
                <form method="POST" action="{{ route('blacklist.destroy', $b->blocked_user_id) }}"
                    onsubmit="return confirm(@js('Remove ' . $b->blockedUser->name . ' from your blacklist?'))">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="text-sm rounded-lg px-3 py-1 border hover:bg-slate-50">Unblock</button>
                </form>
            </div>
        @empty
            <div class="bg-white rounded-xl shadow p-8 text-center text-slate-500">
                You have not blacklisted anyone. You can blacklist a borrower from a request or from a transaction.
            </div>
        @endforelse
    </div>
</x-layouts.app>
