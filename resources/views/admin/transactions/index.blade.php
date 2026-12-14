<x-layouts.app title="Transactions - Circlo">
    @php
        $filters = array_filter(
            ['q' => $q, 'from' => $from, 'to' => $to],
            fn ($value) => $value !== null && $value !== '',
        );
        $tabs = [
            ['label' => 'All', 'status' => null],
            ['label' => 'Active', 'status' => 'Active'],
            ['label' => 'Completed', 'status' => 'Completed'],
        ];
    @endphp

    <div class="mx-auto max-w-[1400px]">
        <header class="mb-7">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Transactions</h1>
            <p class="mt-2 text-sm text-[#5b6478] sm:text-base">
                Every accepted request, from pickup to confirmed return. Pending requests are not transactions.
            </p>
        </header>

        <form method="GET" action="{{ route('admin.transactions.index') }}"
            class="mb-5 rounded-xl border border-[#e2e5ee] bg-white p-3 sm:p-4">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="flex flex-col gap-3 md:flex-row">
                <nav class="flex shrink-0 gap-1 self-start rounded-md border border-[#e2e5ee] p-1"
                    aria-label="Transaction status">
                    @foreach ($tabs as $tab)
                        @php
                            $isSelected = $status === $tab['status'];
                            $tabParams = $tab['status'] === null
                                ? $filters
                                : ['status' => $tab['status']] + $filters;
                        @endphp
                        <a href="{{ route('admin.transactions.index', $tabParams) }}"
                            @if ($isSelected) aria-current="page" @endif
                            class="inline-flex h-7 items-center rounded px-2.5 text-xs font-medium {{ $isSelected ? 'bg-[#0e1a4a] text-white' : 'text-[#5b6478] hover:bg-[#f4f5f8] hover:text-[#0e1a4a]' }}">
                            {{ $tab['label'] }}
                        </a>
                    @endforeach
                </nav>

                <label class="relative min-w-0 flex-1">
                    <span class="sr-only">Search item, owner, or borrower</span>
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[#8790a3]" />
                    <input name="q" value="{{ $q }}" type="search"
                        placeholder="Search item, owner or borrower"
                        class="h-9 w-full rounded-md border border-[#d9deeb] bg-white pl-10 pr-3 text-sm text-[#0e1a4a] placeholder:text-[#8790a3] focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">
                </label>
            </div>

            <div class="mt-3 grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end">
                <label class="grid gap-1 text-xs font-medium text-[#0e1a4a]">
                    From
                    <input name="from" type="date" value="{{ $from }}" onchange="this.form.requestSubmit()"
                        class="h-9 w-full rounded-md border border-[#d9deeb] bg-white px-3 text-sm font-normal text-[#0e1a4a] focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">
                </label>
                <label class="grid gap-1 text-xs font-medium text-[#0e1a4a]">
                    To
                    <input name="to" type="date" value="{{ $to }}" onchange="this.form.requestSubmit()"
                        class="h-9 w-full rounded-md border border-[#d9deeb] bg-white px-3 text-sm font-normal text-[#0e1a4a] focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">
                </label>
                <a href="{{ route('admin.transactions.index') }}"
                    class="h-9 self-end px-2 text-xs text-[#8790a3] hover:text-[#0e1a4a] sm:pb-2">
                    Clear filters
                </a>
            </div>

            @if ($errors->any())
                <div class="mt-3 rounded-md border border-[#f0c9c7] bg-[#fff5f4] p-3 text-sm text-[#c33c35]"
                    role="alert">
                    @foreach ($errors->all() as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </div>
            @endif
            <button type="submit" class="sr-only">Apply transaction filters</button>
        </form>

        <section class="overflow-hidden rounded-xl border border-[#e2e5ee] bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-[#fafbfc] text-[#5b6478]">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium sm:px-5">ID</th>
                            <th scope="col" class="px-4 py-3 font-medium">Item</th>
                            <th scope="col" class="px-4 py-3 font-medium">Borrower &rarr; owner</th>
                            <th scope="col" class="px-4 py-3 font-medium">Dates</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7eaf1]">
                        @forelse ($transactions as $transaction)
                            @php
                                $sharingRequest = $transaction->sharingRequest;
                                $isOverdue = $transaction->status === 'Active' && $transaction->end_date->lt(today());
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 text-[#35436d] sm:px-5">
                                    TX-{{ str_pad((string) $transaction->id, 4, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <a href="{{ route('admin.transactions.show', $transaction) }}"
                                        class="font-medium text-[#0e1a4a] hover:underline">
                                        {{ $sharingRequest->itemListing->item_name }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-[#0e1a4a]">
                                    {{ $sharingRequest->requester->name }} &rarr;
                                    {{ $sharingRequest->itemListing->owner->name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-[#0e1a4a]">
                                    {{ $transaction->start_date->format('j M') }} -
                                    {{ $transaction->end_date->format('j M Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($transaction->status === 'Active')
                                            <span
                                                class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-[#e9efff] px-2.5 py-1 text-xs font-medium text-[#3155d9]">
                                                <span class="size-1.5 rounded-full bg-[#3155d9]" aria-hidden="true"></span>
                                                Active
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-[#e7f5ef] px-2.5 py-1 text-xs font-medium text-[#16794e]">
                                                <span class="size-1.5 rounded-full bg-[#16815b]" aria-hidden="true"></span>
                                                Completed
                                            </span>
                                        @endif

                                        @if ($transaction->status === 'Active' && $transaction->itemReturn?->status === 'Awaiting Confirmation')
                                            <span
                                                class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-[#fff3df] px-2.5 py-1 text-xs font-medium text-[#945900]">
                                                <span class="size-1.5 rounded-full bg-[#a86a00]" aria-hidden="true"></span>
                                                Awaiting confirmation
                                            </span>
                                        @elseif ($isOverdue)
                                            <span
                                                class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-[#ffebea] px-2.5 py-1 text-xs font-medium text-[#c33c35]">
                                                <span class="size-1.5 rounded-full bg-[#cf3f38]" aria-hidden="true"></span>
                                                Overdue
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <p class="font-medium text-[#0e1a4a]">No transactions found</p>
                                    <p class="mt-1 text-sm text-[#697287]">
                                        {{ $q !== '' || $status || $from || $to
                                            ? 'Try changing the search, date range, or status filter.'
                                            : 'Accepted requests will appear here.' }}
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transactions->hasPages())
                <div class="border-t border-[#e7eaf1] px-4 py-3 sm:px-5">
                    {{ $transactions->links() }}
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
