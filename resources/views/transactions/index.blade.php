<x-layouts.app title="My transactions - Circlo">
    <div class="mx-auto max-w-[1120px]">
        <h1 class="text-2xl font-semibold sm:text-3xl">My transactions</h1>
        <p class="mt-2 text-sm text-[#5b6478] sm:text-base">
            Your own requests and every loan where you are borrowing or lending.
        </p>

        @if ($incomingCount > 0)
            <div
                class="mt-6 flex flex-col gap-3 rounded-[10px] border border-[#cbd6ff] bg-[#edf1ff] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="flex items-center gap-2 text-sm text-[#0e1a4a]">
                    <x-icon name="inbox" class="size-5 text-[#2146d0]" />
                    <span><strong>{{ $incomingCount }}
                            {{ \Illuminate\Support\Str::plural('request', $incomingCount) }}</strong>
                        waiting for your decision</span>
                </p>
                <a href="{{ route('requests.index') }}"
                    class="inline-flex items-center gap-1 self-start text-sm font-medium text-[#2146d0] hover:underline sm:self-auto">
                    Incoming requests
                    <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                        aria-hidden="true">
                        <path d="M3 8h10m-4-4 4 4-4 4" />
                    </svg>
                </a>
            </div>
        @endif

        <nav class="mt-7 flex gap-1 overflow-x-auto border-b border-[#e2e5ee]" aria-label="Transaction status">
            @foreach (['pending' => 'Pending', 'active' => 'Active', 'completed' => 'Completed'] as $key => $label)
                <a href="{{ route('transactions.index', ['tab' => $key]) }}"
                    @if ($tab === $key) aria-current="page" @endif
                    class="inline-flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-sm font-medium sm:px-4 {{ $tab === $key ? 'border-[#2146d0] text-[#0e1a4a]' : 'border-transparent text-[#5b6478] hover:text-[#0e1a4a]' }}">
                    {{ $label }}
                    <span
                        class="grid min-w-5 place-items-center rounded-full px-1.5 text-xs leading-5 {{ $tab === $key ? 'bg-[#2146d0] text-white' : 'bg-[#eef0f5] text-[#5b6478]' }}">
                        {{ $counts[$key] }}
                    </span>
                </a>
            @endforeach
        </nav>

        @if ($tab === 'pending')
            <div class="mt-5 grid gap-3">
                @forelse ($requests as $request)
                    @php
                        $listing = $request->itemListing;
                        $totalPrice = $request->totalPrice();
                    @endphp
                    <article
                        class="flex flex-col gap-4 rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            @if ($listing->photos->first())
                                <img src="{{ route('photos.show', $listing->photos->first()->id) }}"
                                    alt="{{ $listing->item_name }}"
                                    class="size-12 shrink-0 rounded-md bg-[#e2e5ee] object-cover">
                            @else
                                <span
                                    class="grid size-12 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                                    <x-icon name="package" class="size-5" />
                                </span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#0e1a4a]">{{ $listing->item_name }}</p>
                                <p class="mt-0.5 truncate text-sm text-[#5b6478]">
                                    Borrowing from {{ $listing->owner->name }}
                                </p>
                            </div>
                        </div>

                        <div class="min-w-0 text-sm sm:w-[260px] sm:shrink-0">
                            <p class="font-medium text-[#0e1a4a]">
                                {{ $request->start_date->format('j M') }} - {{ $request->end_date->format('j M Y') }}
                            </p>
                            <p class="mt-0.5 text-[#5b6478]">
                                {{ $request->days() }} {{ \Illuminate\Support\Str::plural('day', $request->days()) }}
                                &middot;
                                {{ $totalPrice > 0 ? 'Rp ' . number_format($totalPrice, 0, ',', '.') : 'Free' }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-3 sm:justify-end">
                            <x-status-badge :status="$request->status" />
                            <form method="POST" action="{{ route('requests.cancel', $request) }}"
                                onsubmit="return confirm('Cancel this request?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex h-9 items-center justify-center whitespace-nowrap rounded-md border border-[#d8deeb] px-3 text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                                    Cancel request
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <section
                        class="min-h-[280px] rounded-[10px] border border-dashed border-[#cfd5e3] bg-white px-6 py-8 sm:px-10 sm:py-10">
                        <span class="grid size-11 place-items-center rounded-md bg-[#f4f5f8] text-[#0e1a4a]">
                            <x-icon name="calendar-clock" class="size-5" />
                        </span>
                        <h2 class="mt-4 text-base font-semibold">No pending requests</h2>
                        <p class="mt-1.5 max-w-[460px] text-sm leading-relaxed text-[#5b6478]">
                            Requests you send wait here until the owner accepts or rejects them. A pending request is
                            not a transaction yet.
                        </p>
                        <a href="{{ route('explore.index') }}"
                            class="mt-5 inline-flex h-10 items-center rounded-md bg-[#2146d0] px-4 text-sm font-medium text-white hover:bg-[#1b3db7]">
                            Explore items
                        </a>
                    </section>
                @endforelse
            </div>

            @if ($closedRequests->isNotEmpty())
                <section class="mt-7" aria-labelledby="closed-requests-title">
                    <h2 id="closed-requests-title" class="text-sm font-semibold">Rejected and cancelled</h2>
                    <div class="mt-3 overflow-hidden rounded-[10px] border border-[#e2e5ee] bg-white">
                        @foreach ($closedRequests as $request)
                            @php
                                $listing = $request->itemListing;
                                $totalPrice = $request->totalPrice();
                            @endphp
                            <article class="border-b border-[#e2e5ee] p-4 last:border-b-0">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                                    <div class="flex min-w-0 flex-1 items-center gap-3">
                                        @if ($listing->photos->first())
                                            <img src="{{ route('photos.show', $listing->photos->first()->id) }}"
                                                alt="{{ $listing->item_name }}"
                                                class="size-12 shrink-0 rounded-md bg-[#e2e5ee] object-cover">
                                        @else
                                            <span
                                                class="grid size-12 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                                                <x-icon name="package" class="size-5" />
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-[#0e1a4a]">
                                                {{ $listing->item_name }}
                                            </p>
                                            <p class="mt-0.5 truncate text-sm text-[#5b6478]">
                                                Borrowing from {{ $listing->owner->name }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-sm sm:w-[260px] sm:shrink-0">
                                        <p class="font-medium text-[#0e1a4a]">
                                            {{ $request->start_date->format('j M') }} -
                                            {{ $request->end_date->format('j M Y') }}
                                        </p>
                                        <p class="mt-0.5 text-[#5b6478]">
                                            {{ $request->days() }}
                                            {{ \Illuminate\Support\Str::plural('day', $request->days()) }}
                                            &middot;
                                            {{ $totalPrice > 0 ? 'Rp ' . number_format($totalPrice, 0, ',', '.') : 'Free' }}
                                        </p>
                                    </div>
                                    <div class="sm:shrink-0">
                                        <x-status-badge :status="$request->status" />
                                    </div>
                                </div>
                                @if ($request->status === 'Rejected' && $request->rejection_reason)
                                    <p class="mt-3 text-sm text-[#5b6478]">
                                        <span class="font-medium text-[#0e1a4a]">
                                            Reason from {{ $listing->owner->name }}:
                                        </span>
                                        {{ $request->rejection_reason }}
                                    </p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        @elseif ($tab === 'active')
            <div class="mt-5 grid gap-3">
                @forelse ($transactions as $transaction)
                    @php
                        $sharingRequest = $transaction->sharingRequest;
                        $listing = $sharingRequest->itemListing;
                        $isBorrower = (int) $sharingRequest->requester_id === (int) auth()->id();
                        $awaitingConfirmation = $transaction->itemReturn?->status === 'Awaiting Confirmation';
                        $daysUntilDue = (int) \Illuminate\Support\Carbon::today()->diffInDays(
                            $transaction->end_date,
                            false,
                        );
                    @endphp
                    <article
                        class="flex flex-col gap-4 rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            @if ($listing->photos->first())
                                <img src="{{ route('photos.show', $listing->photos->first()->id) }}"
                                    alt="{{ $listing->item_name }}"
                                    class="size-12 shrink-0 rounded-md bg-[#e2e5ee] object-cover">
                            @else
                                <span
                                    class="grid size-12 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                                    <x-icon name="package" class="size-5" />
                                </span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#0e1a4a]">{{ $listing->item_name }}</p>
                                <p class="mt-0.5 truncate text-sm text-[#5b6478]">
                                    {{ $isBorrower ? 'Borrowing from ' . $listing->owner->name : 'Lending to ' . $sharingRequest->requester->name }}
                                </p>
                            </div>
                        </div>

                        <div class="min-w-0 text-sm sm:w-[260px] sm:shrink-0">
                            <p class="font-medium text-[#0e1a4a]">
                                {{ $transaction->start_date->format('j M') }} -
                                {{ $transaction->end_date->format('j M Y') }}
                            </p>
                            @if ($awaitingConfirmation && $transaction->itemReturn)
                                <p class="mt-0.5 text-[#5b6478]">
                                    Return sent {{ $transaction->itemReturn->return_date->format('j M Y') }}
                                </p>
                            @elseif ($daysUntilDue < 0)
                                <p class="mt-0.5 font-medium text-[#bd342a]">
                                    Overdue by {{ abs($daysUntilDue) }}
                                    {{ \Illuminate\Support\Str::plural('day', abs($daysUntilDue)) }}
                                </p>
                            @elseif ($daysUntilDue === 0)
                                <p class="mt-0.5 text-[#5b6478]">Due today</p>
                            @else
                                <p class="mt-0.5 text-[#5b6478]">
                                    Due in {{ $daysUntilDue }}
                                    {{ \Illuminate\Support\Str::plural('day', $daysUntilDue) }}
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 sm:justify-end">
                            @if ($awaitingConfirmation)
                                <span
                                    class="inline-flex h-7 items-center rounded-full bg-[#fff4dd] px-3 text-xs font-medium text-[#8a5a00]">
                                    {{ $isBorrower ? 'Waiting for owner' : 'Awaiting confirmation' }}
                                </span>
                                @unless ($isBorrower)
                                    <a href="{{ route('returns.show', $transaction) }}"
                                        class="inline-flex h-9 items-center justify-center whitespace-nowrap rounded-md bg-[#2146d0] px-3 text-sm font-medium text-white hover:bg-[#1b3db7]">
                                        Confirm return
                                    </a>
                                @endunless
                            @else
                                <span
                                    class="inline-flex h-7 items-center rounded-full bg-[#edf1ff] px-3 text-xs font-medium text-[#2146d0]">
                                    Active
                                </span>
                                @if ($isBorrower)
                                    <form method="POST" action="{{ route('returns.store', $transaction) }}">
                                        @csrf
                                        <button type="submit"
                                            class="inline-flex h-9 items-center justify-center whitespace-nowrap rounded-md px-3 text-sm font-medium text-white {{ $daysUntilDue < 0 ? 'bg-[#bd342a] hover:bg-[#982820]' : 'bg-[#2146d0] hover:bg-[#1b3db7]' }}">
                                            Return item
                                        </button>
                                    </form>
                                @endif
                            @endif
                            <a href="{{ route('transactions.show', $transaction) }}"
                                aria-label="Open transaction for {{ $listing->item_name }}"
                                class="grid size-9 shrink-0 place-items-center rounded-md text-[#0e1a4a] hover:bg-[#f4f5f8]">
                                <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                    stroke-width="1.3" aria-hidden="true">
                                    <path d="M3 8h10m-4-4 4 4-4 4" />
                                </svg>
                            </a>
                        </div>
                    </article>
                @empty
                    <section
                        class="min-h-[280px] rounded-[10px] border border-dashed border-[#cfd5e3] bg-white px-6 py-8 sm:px-10 sm:py-10">
                        <span class="grid size-11 place-items-center rounded-md bg-[#f4f5f8] text-[#0e1a4a]">
                            <x-icon name="arrows" class="size-5" />
                        </span>
                        <h2 class="mt-4 text-base font-semibold">No active loans</h2>
                        <p class="mt-1.5 max-w-[480px] text-sm leading-relaxed text-[#5b6478]">
                            When an owner accepts your request, or you accept someone else's, the loan shows up here
                            until the return is confirmed.
                        </p>
                        <a href="{{ route('explore.index') }}"
                            class="mt-5 inline-flex h-10 items-center rounded-md bg-[#2146d0] px-4 text-sm font-medium text-white hover:bg-[#1b3db7]">
                            Explore items
                        </a>
                    </section>
                @endforelse
            </div>
        @else
            <div class="mt-5 grid gap-3">
                @forelse ($transactions as $transaction)
                    @php
                        $sharingRequest = $transaction->sharingRequest;
                        $listing = $sharingRequest->itemListing;
                        $isBorrower = (int) $sharingRequest->requester_id === (int) auth()->id();
                        $reviewedTypes = $transaction->reviews
                            ->where('author_id', auth()->id())
                            ->pluck('review_type')
                            ->all();
                        $reviewableTypes = $isBorrower ? ['item', 'user'] : ['user'];
                        $canReview = count(array_diff($reviewableTypes, $reviewedTypes)) > 0;
                    @endphp
                    <article
                        class="flex flex-col gap-4 rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:flex-row sm:items-center">
                        <a href="{{ route('transactions.show', $transaction) }}"
                            class="flex min-w-0 flex-1 items-center gap-3">
                            @if ($listing->photos->first())
                                <img src="{{ route('photos.show', $listing->photos->first()->id) }}"
                                    alt="{{ $listing->item_name }}"
                                    class="size-12 shrink-0 rounded-md bg-[#e2e5ee] object-cover">
                            @else
                                <span
                                    class="grid size-12 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                                    <x-icon name="package" class="size-5" />
                                </span>
                            @endif
                            <span class="min-w-0">
                                <span
                                    class="block truncate text-sm font-semibold text-[#0e1a4a]">{{ $listing->item_name }}</span>
                                <span class="mt-0.5 flex flex-wrap items-center gap-2 text-sm text-[#5b6478]">
                                    <span
                                        class="rounded bg-[#edf1ff] px-1.5 py-0.5 text-xs font-medium text-[#2146d0]">
                                        {{ $isBorrower ? 'Borrowing' : 'Lending' }}
                                    </span>
                                    <span>
                                        {{ $isBorrower ? 'from ' . $listing->owner->name : 'to ' . $sharingRequest->requester->name }}
                                    </span>
                                </span>
                            </span>
                        </a>

                        <div class="text-sm sm:w-[240px] sm:shrink-0">
                            <p class="font-medium text-[#0e1a4a]">
                                {{ $transaction->start_date->format('j M') }} -
                                {{ $transaction->end_date->format('j M Y') }}
                            </p>
                            <p class="mt-0.5 text-[#5b6478]">
                                {{ $transaction->total_price > 0 ? 'Rp ' . number_format($transaction->total_price, 0, ',', '.') : 'Free' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                            <span
                                class="inline-flex h-7 items-center rounded-full bg-[#e5f4ed] px-3 text-xs font-medium text-[#27734d]">
                                Confirmed
                            </span>
                            @if ($transaction->itemReturn?->is_late)
                                <span
                                    class="inline-flex h-7 items-center rounded-full bg-[#fff0ee] px-3 text-xs font-medium text-[#bd342a]">
                                    Late
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center justify-between gap-2 sm:justify-end">
                            @if ($canReview)
                                <a href="{{ route('reviews.create', $transaction) }}"
                                    class="inline-flex h-9 items-center justify-center gap-1.5 whitespace-nowrap rounded-md border border-[#d8deeb] px-3 text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                                    <svg class="size-4 text-[#d38a00]" viewBox="0 0 16 16" fill="none"
                                        stroke="currentColor" stroke-width="1.2" aria-hidden="true">
                                        <path
                                            d="m8 1.5 2 4.1 4.5.7-3.25 3.2.77 4.5L8 11.9l-4.02 2.1.77-4.5L1.5 6.3 6 5.6 8 1.5Z" />
                                    </svg>
                                    Rate and review
                                </a>
                            @endif
                            <a href="{{ route('transactions.show', $transaction) }}"
                                aria-label="Open transaction for {{ $listing->item_name }}"
                                class="grid size-9 shrink-0 place-items-center rounded-md text-[#0e1a4a] hover:bg-[#f4f5f8]">
                                <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                    stroke-width="1.3" aria-hidden="true">
                                    <path d="M3 8h10m-4-4 4 4-4 4" />
                                </svg>
                            </a>
                        </div>
                    </article>
                @empty
                    <section
                        class="min-h-[280px] rounded-[10px] border border-dashed border-[#cfd5e3] bg-white px-6 py-8 sm:px-10 sm:py-10">
                        <span class="grid size-11 place-items-center rounded-md bg-[#f4f5f8] text-[#0e1a4a]">
                            <x-icon name="package" class="size-5" />
                        </span>
                        <h2 class="mt-4 text-base font-semibold">No completed loans yet</h2>
                        <p class="mt-1.5 max-w-[480px] text-sm leading-relaxed text-[#5b6478]">
                            A loan is completed once the owner confirms the item came back. You can then leave a review.
                        </p>
                    </section>
                @endforelse
            </div>
        @endif
    </div>
</x-layouts.app>
