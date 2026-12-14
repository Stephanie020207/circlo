<x-layouts.app title="Accounts - Circlo">
    <div class="mx-auto max-w-[1400px]">
        <header class="mb-7">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Accounts</h1>
            <p class="mt-2 text-sm text-[#5b6478] sm:text-base">
                Student accounts. Suspended students cannot log in; removed accounts are closed for good.
            </p>
        </header>

        <form method="GET" action="{{ route('admin.accounts.index') }}"
            class="mb-5 flex flex-col gap-3 sm:flex-row">
            <label class="sr-only" for="account-search">Search accounts</label>
            <input id="account-search" name="q" value="{{ $q }}" type="search"
                placeholder="Search by name or Student ID"
                class="min-w-0 flex-1 rounded-md border border-[#d9deeb] bg-white px-3 py-2 text-sm text-[#0e1a4a] placeholder:text-[#8790a3] focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">
            <label class="sr-only" for="account-status">Filter by status</label>
            <select id="account-status" name="status"
                class="rounded-md border border-[#d9deeb] bg-white px-3 py-2 text-sm text-[#0e1a4a] focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">
                <option value="">All statuses</option>
                @foreach (['Active', 'Suspended', 'Removed'] as $accountStatus)
                    <option value="{{ $accountStatus }}" @selected($status === $accountStatus)>{{ $accountStatus }}</option>
                @endforeach
            </select>
            <button type="submit"
                class="rounded-md bg-[#2146d0] px-4 py-2 text-sm font-medium text-white hover:bg-[#1b3db7]">
                Search
            </button>
        </form>

        <section class="overflow-hidden rounded-xl border border-[#e2e5ee] bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-[#fafbfc] text-[#5b6478]">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium sm:px-5">Name</th>
                            <th scope="col" class="px-4 py-3 font-medium">Student ID</th>
                            <th scope="col" class="px-4 py-3 font-medium">Email</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium sm:px-5">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7eaf1]">
                        @forelse ($accounts as $account)
                            @php
                                $isAdmin = \App\Support\Roles::isAdmin($account);
                                $displayStatus = $isAdmin ? 'Admin' : $account->account_status;
                                $removeWarning = (int) $account->active_count > 0
                                    ? $account->name.' still has '.$account->active_count.' active '.Str::plural('transaction', $account->active_count).'. Remove this account anyway?'
                                    : 'Remove '.$account->name."'s account?";
                                $initials = collect(preg_split('/\s+/', trim($account->name)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                    ->join('');
                                $avatarClasses = [
                                    'bg-[#e7eaff] text-[#2146d0]',
                                    'bg-[#e5f4ed] text-[#16794e]',
                                    'bg-[#fff1de] text-[#945900]',
                                    'bg-[#f4e9f2] text-[#8b4776]',
                                    'bg-[#e8f2f7] text-[#21617d]',
                                ][$account->id % 5];
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 sm:px-5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-semibold {{ $avatarClasses }}">
                                            {{ $initials }}
                                        </span>
                                        <span class="font-medium text-[#0e1a4a]">{{ $account->name }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-[#5b6478]">
                                    {{ $account->student_id ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-[#5b6478]">{{ $account->email }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-status-badge :status="$displayStatus" compact />
                                </td>
                                <td class="px-4 py-3 text-right sm:px-5">
                                    @if ($isAdmin)
                                        <span class="text-[#8790a3]">—</span>
                                    @elseif ($account->account_status === 'Removed')
                                        <span class="text-xs font-medium text-[#8790a3]">Closed</span>
                                    @else
                                        <div class="flex justify-end gap-2">
                                            @if ($account->account_status === 'Suspended')
                                                <form method="POST"
                                                    action="{{ route('admin.accounts.reactivate', $account) }}">
                                                    @csrf
                                                    <button type="submit"
                                                        class="inline-flex h-8 items-center justify-center px-2 text-sm font-medium text-[#0e1a4a] hover:underline">
                                                        Reactivate
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST"
                                                    action="{{ route('admin.accounts.suspend', $account) }}"
                                                    onsubmit="return confirm(@js('Suspend '.$account->name.'? They will not be able to log in.'))">
                                                    @csrf
                                                    <button type="submit"
                                                        class="inline-flex h-8 items-center justify-center px-2 text-sm font-medium text-[#0e1a4a] hover:underline">
                                                        Suspend
                                                    </button>
                                                </form>
                                            @endif
                                            <form method="POST"
                                                action="{{ route('admin.accounts.remove', $account) }}"
                                                onsubmit="return confirm(@js($removeWarning))">
                                                @csrf
                                                <button type="submit"
                                                    class="inline-flex h-8 min-w-[75px] items-center justify-center rounded-md border border-[#f1bfbb] bg-white px-3 text-sm font-medium text-[#d8312a] hover:bg-[#fff7f6]">
                                                    Remove
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <p class="font-medium text-[#0e1a4a]">No accounts found</p>
                                    <p class="mt-1 text-sm text-[#697287]">Try changing the search or status filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($accounts->hasPages())
                <div class="border-t border-[#e7eaf1] px-4 py-3 sm:px-5">
                    {{ $accounts->links() }}
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
