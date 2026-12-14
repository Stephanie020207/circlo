@php
    $itemReturn = $transaction->itemReturn;
    $hasReturn = $itemReturn !== null;
    $isOverdue = $transaction->status === 'Active' && ! $hasReturn && $daysLeft < 0;
    $isAwaitingConfirmation = $transaction->status === 'Active'
        && $itemReturn?->status === 'Awaiting Confirmation';
    $contact = $isBorrower ? $listing->owner : $sr->requester;
    $contactRole = $isBorrower ? 'Owner' : 'Borrower';
    $contactInitials = collect(preg_split('/\s+/', trim($contact->name)))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->join('');
    $memberSince = \Illuminate\Support\Carbon::parse($contact->member_since ?? $contact->created_at)->format('M Y');
    $hasStarted = $transaction->start_date->lte(today());
    $activeStep = $transaction->status === 'Completed'
        ? null
        : (! $hasStarted ? 1 : (! $hasReturn ? 2 : 3));
    $timelineSteps = [
        ['label' => 'Requested', 'detail' => $sr->created_at->format('j M'), 'complete' => true],
        [
            'label' => 'Borrowed',
            'detail' => $transaction->start_date->format('j M'),
            'complete' => $hasStarted,
            'overdue' => $isOverdue,
        ],
        [
            'label' => 'Return sent',
            'detail' => $hasReturn
                ? $itemReturn->return_date->format('j M')
                : 'Due ' . $transaction->end_date->format('j M'),
            'complete' => $hasReturn,
        ],
        [
            'label' => 'Return confirmed',
            'detail' => $transaction->status === 'Completed' && $itemReturn?->confirmed_at
                ? $itemReturn->confirmed_at->format('j M')
                : '—',
            'complete' => $transaction->status === 'Completed',
        ],
    ];
    $reviewedTypes = $transaction->reviews
        ->where('author_id', auth()->id())
        ->pluck('review_type')
        ->all();
    $reviewableTypes = $isBorrower ? ['item', 'user'] : ['user'];
    $canReview = $transaction->status === 'Completed'
        && count(array_diff($reviewableTypes, $reviewedTypes)) > 0;
@endphp

<x-layouts.app title="{{ $listing->item_name }} - Circlo">
    <div class="mx-auto max-w-[1120px]">
        <a href="{{ route('transactions.index', ['tab' => strtolower($transaction->status)]) }}"
            class="inline-flex items-center gap-1.5 text-sm text-[#5b6478] hover:text-[#0e1a4a]">
            <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                aria-hidden="true">
                <path d="M10 3 5 8l5 5M5 8h9" />
            </svg>
            Back to My transactions
        </a>

        <div class="mt-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold sm:text-3xl">{{ $listing->item_name }}</h1>
                <p class="mt-1 text-sm text-[#5b6478]">
                    You are {{ $isBorrower ? 'borrowing from ' . $contact->name : 'lending to ' . $contact->name }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full bg-[#edf1ff] px-3 text-xs font-medium text-[#2146d0]">
                    <span class="size-1.5 rounded-full bg-[#2146d0]"></span>
                    {{ $transaction->status }}
                </span>
                @if ($isOverdue)
                    <span class="inline-flex h-7 items-center gap-1.5 rounded-full bg-[#fff0ee] px-3 text-xs font-medium text-[#bd342a]">
                        <span class="size-1.5 rounded-full bg-[#bd342a]"></span>
                        Overdue
                    </span>
                @elseif ($isAwaitingConfirmation)
                    <span class="inline-flex h-7 items-center gap-1.5 rounded-full bg-[#fff4dd] px-3 text-xs font-medium text-[#8a5a00]">
                        <span class="size-1.5 rounded-full bg-[#b87500]"></span>
                        Awaiting confirmation
                    </span>
                @elseif ($transaction->itemReturn?->is_late)
                    <span class="inline-flex h-7 items-center gap-1.5 rounded-full bg-[#fff0ee] px-3 text-xs font-medium text-[#bd342a]">
                        <span class="size-1.5 rounded-full bg-[#bd342a]"></span>
                        Late
                    </span>
                @endif
            </div>
        </div>

        @if ($isOwner && $isAwaitingConfirmation)
            <section class="mt-5 flex items-start gap-3 rounded-md border border-[#f1d8a8] bg-[#fff4dd] px-4 py-3 text-sm"
                aria-label="Return awaiting confirmation">
                <svg class="mt-0.5 size-4 shrink-0 text-[#a66a00]" viewBox="0 0 16 16" fill="none"
                    stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                    <path d="M8 1.5 14.5 13h-13L8 1.5Z" />
                    <path d="M8 5.5v3.2m0 1.6v.2" />
                </svg>
                <div>
                    <p class="font-medium text-[#8a5a00]">
                        {{ $contact->name }} marked this as returned on {{ $itemReturn->return_date->format('j M Y') }}
                    </p>
                    <p class="mt-0.5 text-[#5b6478]">Check that you have it and that it is in the agreed condition.</p>
                    <a href="{{ route('returns.show', $transaction) }}"
                        class="mt-1.5 inline-block font-medium text-[#2146d0] hover:underline">
                        Check and confirm the return
                    </a>
                </div>
            </section>
        @elseif ($isBorrower && $isOverdue)
            <section class="mt-5 flex items-start gap-3 rounded-md border border-[#f3cdca] bg-[#fff0ee] px-4 py-3 text-sm"
                aria-label="Overdue loan">
                <svg class="mt-0.5 size-4 shrink-0 text-[#bd342a]" viewBox="0 0 16 16" fill="none"
                    stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                    <circle cx="8" cy="8" r="6.5" />
                    <path d="M8 4.5v4m0 2v.2" />
                </svg>
                <div>
                    <p class="font-medium text-[#bd342a]">
                        This loan is {{ abs($daysLeft) }} {{ \Illuminate\Support\Str::plural('day', abs($daysLeft)) }} overdue
                    </p>
                    <p class="mt-0.5 text-[#5b6478]">
                        It was due on {{ $transaction->end_date->format('j M Y') }}. Return it to {{ $contact->name }} as soon as you can. You can still return it; it will be recorded as Late.
                    </p>
                </div>
            </section>
        @elseif ($isBorrower && $isAwaitingConfirmation)
            <section class="mt-5 rounded-md border border-[#cbd6ff] bg-[#edf1ff] px-4 py-3 text-sm text-[#0e1a4a]">
                You marked this item as returned on {{ $itemReturn->return_date->format('j M Y') }}. The owner still needs to confirm it.
            </section>
        @endif

        <div class="mt-5 grid items-start gap-4 lg:grid-cols-[minmax(0,1.35fr)_minmax(300px,0.72fr)]">
            <div class="grid min-w-0 gap-4">
                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="loan-timeline-title">
                    <h2 id="loan-timeline-title" class="text-sm font-semibold">Loan timeline</h2>
                    <div class="mt-4 grid grid-cols-4 gap-2">
                        @foreach ($timelineSteps as $index => $step)
                            @php
                                $isActive = $activeStep === $index;
                                $isComplete = $step['complete'];
                                $isLateStep = $isOverdue && $index === 2;
                                $markerClass = $isComplete
                                    ? 'border-[#2146d0] bg-[#2146d0] text-white'
                                    : ($isLateStep
                                        ? 'border-[#bd342a] bg-white text-[#bd342a]'
                                        : ($isActive
                                            ? 'border-[#2146d0] bg-white text-[#2146d0]'
                                            : 'border-[#cfd5e3] bg-white text-[#9aa3b5]'));
                            @endphp
                            <div class="relative min-w-0">
                                <div class="flex items-center">
                                    <span class="relative z-10 grid size-6 shrink-0 place-items-center rounded-full border {{ $markerClass }}">
                                        @if ($isComplete)
                                            <svg class="size-3.5" viewBox="0 0 16 16" fill="none"
                                                stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path d="m3.5 8 3 3 6-6" />
                                            </svg>
                                        @else
                                            <span class="size-2 rounded-full {{ $isActive || $isLateStep ? 'bg-current' : 'bg-transparent' }}"></span>
                                        @endif
                                    </span>
                                    @if ($index < count($timelineSteps) - 1)
                                        @php
                                            $lateSegment = $isOverdue && $index === 1;
                                            $segmentClass = $lateSegment
                                                ? 'bg-[#bd342a]'
                                                : ($isComplete ? 'bg-[#2146d0]' : 'bg-[#e2e5ee]');
                                        @endphp
                                        <span class="absolute left-6 right-0 top-3 h-px {{ $segmentClass }}"></span>
                                    @endif
                                </div>
                                <p class="mt-2 truncate text-[11px] font-medium text-[#0e1a4a] sm:text-xs">
                                    {{ $step['label'] }}
                                </p>
                                <p class="mt-0.5 truncate text-[10px] {{ $isLateStep || ($isOverdue && $index === 1) ? 'text-[#bd342a]' : 'text-[#5b6478]' }} sm:text-xs">
                                    {{ $step['detail'] }}
                                </p>
                                @if ($isOverdue && $index === 1)
                                    <p class="mt-0.5 text-[10px] font-medium text-[#bd342a] sm:text-xs">
                                        Overdue {{ abs($daysLeft) }}d
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="item-summary-title">
                    <div class="flex items-center gap-3">
                        @if ($listing->photos->first())
                            <img src="{{ route('photos.show', $listing->photos->first()->id) }}"
                                alt="{{ $listing->item_name }}"
                                class="size-12 shrink-0 rounded-md bg-[#e2e5ee] object-cover">
                        @else
                            <span class="grid size-12 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                                <x-icon name="package" class="size-5" />
                            </span>
                        @endif
                        <div class="min-w-0">
                            <h2 id="item-summary-title" class="truncate text-sm font-semibold">{{ $listing->item_name }}</h2>
                            <p class="mt-0.5 truncate text-xs text-[#5b6478]">
                                {{ $listing->listingType->type_name }} &middot; {{ $listing->pickup_location }}
                            </p>
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-xs">
                        <div>
                            <dt class="text-[#687287]">Period</dt>
                            <dd class="mt-1 font-medium text-[#0e1a4a]">
                                {{ $transaction->start_date->format('j M') }} - {{ $transaction->end_date->format('j M Y') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[#687287]">Return date</dt>
                            <dd class="mt-1 font-medium text-[#0e1a4a]">{{ $transaction->end_date->format('j M Y') }}</dd>
                        </div>
                        @if ($transaction->status === 'Active' && ! $hasReturn)
                            <div>
                                <dt class="text-[#687287]">Days left</dt>
                                <dd class="mt-1 font-medium {{ $isOverdue ? 'text-[#bd342a]' : 'text-[#0e1a4a]' }}">
                                    @if ($isOverdue)
                                        Overdue by {{ abs($daysLeft) }} {{ \Illuminate\Support\Str::plural('day', abs($daysLeft)) }}
                                    @elseif ($daysLeft === 0)
                                        Due today
                                    @else
                                        {{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} left
                                    @endif
                                </dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-[#687287]">Status</dt>
                            <dd class="mt-1 font-medium text-[#0e1a4a]">
                                {{ $transaction->status === 'Completed' ? 'Completed' : ($hasReturn ? 'Returned' : 'Active') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[#687287]">Return status</dt>
                            <dd class="mt-1 font-medium text-[#0e1a4a]">
                                @if ($hasReturn)
                                {{ \Illuminate\Support\Str::ucfirst(\Illuminate\Support\Str::lower($itemReturn->status)) }}, returned {{ $itemReturn->return_date->format('j M Y') }}
                                @else
                                    Not returned yet
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[#687287]">Total</dt>
                            <dd class="mt-1 font-medium text-[#0e1a4a]">
                                {{ $transaction->total_price > 0 ? 'Rp ' . number_format($transaction->total_price, 0, ',', '.') : 'Free' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[#687287]">Transaction ID</dt>
                            <dd class="mt-1 font-medium text-[#0e1a4a]">{{ sprintf('TX-%04d', $transaction->id) }}</dd>
                        </div>
                    </dl>
                </section>
            </div>

            <aside class="grid gap-4">
                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="contact-title">
                    <h2 id="contact-title" class="text-xs text-[#687287]">{{ $contactRole }}</h2>
                    <div class="mt-2.5 flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full {{ $isBorrower ? 'bg-[#f8e0de] text-[#a73730]' : 'bg-[#dfe5ff] text-[#2146d0]' }} text-sm font-semibold">
                            {{ $contactInitials }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-[#0e1a4a]">{{ $contact->name }}</p>
                            <p class="mt-0.5 text-xs text-[#687287]">Member since {{ $memberSince }}</p>
                        </div>
                    </div>
                    <div class="mt-3 grid gap-1.5 text-xs text-[#0e1a4a]">
                        <p>{{ $contact->phone_number ?: '—' }}</p>
                        <p class="break-all">{{ $contact->email ?: '—' }}</p>
                    </div>
                </section>

                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="transaction-actions-title">
                    <h2 id="transaction-actions-title" class="text-xs text-[#687287]">Actions</h2>
                    <div class="mt-3 grid gap-2">
                        @if ($transaction->status === 'Active' && $isBorrower && ! $hasReturn)
                            <form method="POST" action="{{ route('returns.store', $transaction) }}"
                                onsubmit="return confirm('Mark this item as returned?')">
                                @csrf
                                <button type="submit"
                                    class="h-9 w-full rounded-md px-3 text-sm font-medium text-white {{ $isOverdue ? 'bg-[#bd342a] hover:bg-[#a52d25]' : 'bg-[#2146d0] hover:bg-[#1b3db7]' }}">
                                    Return item
                                </button>
                            </form>
                        @elseif ($isOwner && $isAwaitingConfirmation)
                            <a href="{{ route('returns.show', $transaction) }}"
                                class="flex h-9 items-center justify-center rounded-md bg-[#2146d0] px-3 text-sm font-medium text-white hover:bg-[#1b3db7]">
                                Confirm return
                            </a>
                        @elseif ($isBorrower && $hasReturn && $transaction->status === 'Active')
                            <p class="text-sm text-[#5b6478]">Waiting for the owner to confirm the return.</p>
                        @elseif ($isOwner && $transaction->status === 'Active')
                            <p class="text-sm text-[#5b6478]">The borrower has not returned the item yet.</p>
                        @endif

                        @if ($isOwner)
                            <div class="grid gap-2 border-t border-[#e2e5ee] pt-3">
                                @if ($isBlocked)
                                    <form method="POST" action="{{ route('blacklist.destroy', $sr->requester_id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-[#5b6478] hover:text-[#0e1a4a]">
                                            Unblock borrower
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('blacklist.store', $sr->requester_id) }}"
                                        onsubmit="return confirm(@js('Block ' . $sr->requester->name . '?'))">
                                        @csrf
                                        <button type="submit"
                                            class="inline-flex items-center gap-1.5 text-sm font-medium text-[#bd342a] hover:text-[#a52d25]">
                                            <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                                stroke-width="1.3" aria-hidden="true">
                                                <circle cx="8" cy="8" r="6.5" />
                                                <path d="m3.5 3.5 9 9" />
                                            </svg>
                                            Block borrower
                                        </button>
                                    </form>
                                @endif
                                <button type="button" disabled title="Reporting is not available yet"
                                    class="inline-flex w-fit cursor-not-allowed items-center gap-1.5 text-xs text-[#687287]"
                                    aria-disabled="true">
                                    <svg class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                        stroke-width="1.2" aria-hidden="true">
                                        <path d="M4 14V2" />
                                        <path d="M4 3c3-2 5 2 9 0v6c-4 2-6-2-9 0" />
                                    </svg>
                                    Report borrower
                                </button>
                            </div>
                        @elseif ($isBorrower)
                            <div class="border-t border-[#e2e5ee] pt-3">
                                <button type="button" disabled title="Reporting is not available yet"
                                    class="inline-flex cursor-not-allowed items-center gap-1.5 text-xs text-[#687287]"
                                    aria-disabled="true">
                                    <svg class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                        stroke-width="1.2" aria-hidden="true">
                                        <path d="M4 14V2" />
                                        <path d="M4 3c3-2 5 2 9 0v6c-4 2-6-2-9 0" />
                                    </svg>
                                    Report owner
                                </button>
                            </div>
                        @endif

                        @if ($canReview)
                            <a href="{{ route('reviews.create', $transaction) }}"
                                class="flex h-9 items-center justify-center rounded-md border border-[#d8deeb] px-3 text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                                Rate and review
                            </a>
                        @elseif ($transaction->status === 'Completed')
                            <p class="text-sm text-[#5b6478]">You have reviewed this transaction.</p>
                        @endif
                    </div>
                </section>
            </aside>
        </div>
    </div>
</x-layouts.app>
