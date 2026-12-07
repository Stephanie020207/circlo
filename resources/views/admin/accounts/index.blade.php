<x-layouts.app title="Accounts - Circlo">
    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Student Accounts</h1>
    <p class="text-slate-500 mb-4">{{ $accounts->total() }} {{ Str::plural('account', $accounts->total()) }}</p>

    {{-- UI-21 Account Management Page --}}
    <form method="GET" action="{{ route('admin.accounts.index') }}"
        class="flex flex-col gap-3 sm:flex-row mb-6 max-w-6xl">
        <input name="q" value="{{ $q }}" placeholder="Search by name, email, or Student ID..."
            class="flex-1 border border-slate-300 rounded-lg px-3 py-2 bg-white">
        <x-button type="submit">Search</x-button>
        <a href="{{ route('admin.accounts.index') }}"
            class="px-4 py-2 border rounded-lg text-center hover:bg-slate-50">Clear</a>
    </form>

    <div class="max-w-6xl">
        @forelse ($accounts as $a)
            @php
                $warn =
                    (int) $a->active_count > 0
                        ? $a->name .
                            ' still has ' .
                            $a->active_count .
                            ' active ' .
                            Str::plural('transaction', $a->active_count) .
                            '. Remove this account anyway?'
                        : 'Remove ' . $a->name . "'s account?";
            @endphp
            <div class="bg-white rounded-xl shadow p-4 mb-3 flex flex-col gap-3 md:flex-row md:items-center">
                <div class="flex-1 min-w-0">
                    <p class="font-semibold">{{ $a->name }}</p>
                    <p class="text-sm text-slate-500 break-all">{{ $a->student_id }} &middot; {{ $a->email }}</p>
                    <p class="text-xs text-slate-500">
                        {{ $a->listings_count }} published {{ Str::plural('item', $a->listings_count) }}
                        &middot; {{ $a->active_count }} active {{ Str::plural('transaction', $a->active_count) }}
                    </p>
                </div>

                <x-status-badge :status="$a->account_status" />

                <div class="flex gap-2">
                    @if ($a->account_status === 'Active')
                        <form method="POST" action="{{ route('admin.accounts.suspend', $a) }}"
                            onsubmit="return confirm(@js('Suspend ' . $a->name . '? They will not be able to log in.'))">
                            @csrf
                            <button type="submit"
                                class="text-sm rounded-lg px-3 py-1 bg-amber-100 text-amber-800 hover:bg-amber-200">Suspend</button>
                        </form>
                    @endif
                    @if ($a->account_status !== 'Removed')
                        <form method="POST" action="{{ route('admin.accounts.remove', $a) }}"
                            onsubmit="return confirm(@js($warn))">
                            @csrf
                            <button type="submit"
                                class="text-sm rounded-lg px-3 py-1 bg-red-100 text-red-700 hover:bg-red-200">Remove</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl shadow p-8 text-center text-slate-500">
                {{ $q !== '' ? 'No accounts found. Try a different keyword.' : 'There are no student accounts yet.' }}
            </div>
        @endforelse

        <div class="mt-6">{{ $accounts->links() }}</div>
    </div>
</x-layouts.app>
