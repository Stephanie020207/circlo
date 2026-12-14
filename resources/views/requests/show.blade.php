@php
    $transaction = $req->transaction;
    $itemReturn = $transaction?->itemReturn;
    $hasBorrowed = $transaction && $transaction->start_date->lte(today());
    $hasReturn = $itemReturn !== null;
    $hasConfirmation = $transaction?->status === 'Completed';
    $activeStep = null;

    if ($req->status === 'Pending') {
        $activeStep = 1;
    } elseif ($req->status === 'Accepted') {
        $activeStep = ! $hasBorrowed ? 1 : (! $hasReturn ? 2 : (! $hasConfirmation ? 3 : null));
    }

    $timelineSteps = [
        ['label' => 'Requested', 'detail' => $req->created_at->format('j M'), 'complete' => true],
        [
            'label' => 'Borrowed',
            'detail' => 'From ' . $req->start_date->format('j M'),
            'complete' => $hasBorrowed,
        ],
        [
            'label' => 'Return sent',
            'detail' => $hasReturn ? $itemReturn->return_date->format('j M') : 'Due ' . $req->end_date->format('j M'),
            'complete' => $hasReturn,
        ],
        [
            'label' => 'Return confirmed',
            'detail' => $hasConfirmation && $itemReturn?->confirmed_at
                ? $itemReturn->confirmed_at->format('j M')
                : '—',
            'complete' => $hasConfirmation,
        ],
    ];
    $formatRating = fn ($rating) => $rating === null ? '—' : number_format((float) $rating, 1) . ' / 5';
    $ratingMetrics = [
        ['Communication', $formatRating($borrowerHistory['communication_rating'])],
        ['Punctuality', $formatRating($borrowerHistory['punctuality_rating'])],
        ['Returned condition', $formatRating($borrowerHistory['returned_condition_rating'])],
        ['Overall', $formatRating($borrowerHistory['overall_rating'])],
    ];
    $totalPrice = $req->totalPrice();
@endphp

<x-layouts.app title="Request from {{ $req->requester->name }} - Circlo">
    <div class="mx-auto max-w-[1120px]">
        <a href="{{ route('requests.index') }}"
            class="inline-flex items-center gap-1.5 text-sm text-[#5b6478] hover:text-[#0e1a4a]">
            <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                aria-hidden="true">
                <path d="M10 3 5 8l5 5M5 8h9" />
            </svg>
            Back to Incoming requests
        </a>

        <div class="mt-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold sm:text-3xl">Request from {{ $req->requester->name }}</h1>
                <p class="mt-1 text-sm text-[#5b6478]">
                    {{ $req->itemListing->item_name }} &middot;
                    {{ $req->start_date->format('j M') }} - {{ $req->end_date->format('j M Y') }}
                </p>
            </div>
            <x-status-badge :status="$req->status" />
        </div>

        <div class="mt-5 grid items-start gap-4 lg:grid-cols-[minmax(0,1.35fr)_minmax(300px,0.9fr)]">
            <div class="grid min-w-0 gap-4">
                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="loan-timeline-title">
                    <h2 id="loan-timeline-title" class="text-sm font-semibold">Loan timeline</h2>
                    <div class="mt-4 grid grid-cols-4 gap-2">
                        @foreach ($timelineSteps as $index => $step)
                            @php
                                $isActive = $activeStep === $index;
                                $isComplete = $step['complete'];
                                $markerClass = $isComplete
                                    ? 'border-[#2146d0] bg-[#2146d0] text-white'
                                    : ($isActive
                                        ? 'border-[#2146d0] bg-white text-[#2146d0]'
                                        : 'border-[#cfd5e3] bg-white text-[#9aa3b5]');
                            @endphp
                            <div class="relative min-w-0">
                                <div class="flex items-center">
                                    <span
                                        class="relative z-10 grid size-6 shrink-0 place-items-center rounded-full border {{ $markerClass }}">
                                        @if ($isComplete)
                                            <svg class="size-3.5" viewBox="0 0 16 16" fill="none"
                                                stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                                <path d="m3.5 8 3 3 6-6" />
                                            </svg>
                                        @else
                                            <span class="size-2 rounded-full {{ $isActive ? 'bg-[#2146d0]' : 'bg-transparent' }}"></span>
                                        @endif
                                    </span>
                                    @if ($index < count($timelineSteps) - 1)
                                        <span
                                            class="absolute left-6 right-0 top-3 h-px {{ $isComplete ? 'bg-[#2146d0]' : 'bg-[#e2e5ee]' }}"></span>
                                    @endif
                                </div>
                                <p class="mt-2 truncate text-[11px] font-medium text-[#0e1a4a] sm:text-xs">
                                    {{ $step['label'] }}
                                </p>
                                <p class="mt-0.5 truncate text-[10px] text-[#5b6478] sm:text-xs">
                                    {{ $step['detail'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="request-summary-title">
                    <h2 id="request-summary-title" class="text-sm font-semibold">Request</h2>
                    <div class="mt-3 flex items-center gap-3">
                        @if ($req->itemListing->photos->first())
                            <img src="{{ route('photos.show', $req->itemListing->photos->first()->id) }}"
                                alt="{{ $req->itemListing->item_name }}"
                                class="size-12 shrink-0 rounded-md bg-[#e2e5ee] object-cover">
                        @else
                            <span
                                class="grid size-12 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                                <x-icon name="package" class="size-5" />
                            </span>
                        @endif
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-[#0e1a4a]">
                                {{ $req->itemListing->item_name }}
                            </p>
                            <p class="mt-0.5 truncate text-xs text-[#5b6478]">
                                {{ $req->itemListing->listingType->type_name }} &middot;
                                {{ $req->itemListing->pickup_location }}
                            </p>
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-xs">
                        <div>
                            <dt class="text-[#687287]">Dates</dt>
                            <dd class="mt-1 font-medium text-[#0e1a4a]">
                                {{ $req->start_date->format('j M') }} - {{ $req->end_date->format('j M Y') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[#687287]">Duration</dt>
                            <dd class="mt-1 font-medium text-[#0e1a4a]">
                                {{ $req->days() }} {{ \Illuminate\Support\Str::plural('day', $req->days()) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[#687287]">Total</dt>
                            <dd class="mt-1 font-medium text-[#0e1a4a]">
                                {{ $totalPrice > 0 ? 'Rp ' . number_format($totalPrice, 0, ',', '.') : 'Free' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[#687287]">Requested on</dt>
                            <dd class="mt-1 font-medium text-[#0e1a4a]">{{ $req->created_at->format('j M Y') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 border-t border-[#e2e5ee] pt-3">
                        <h3 class="text-xs font-medium text-[#687287]">Note</h3>
                        <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-[#0e1a4a]">
                            {{ $req->note ?: 'No note from the requester.' }}
                        </p>
                    </div>
                </section>

                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="requester-title">
                    <h2 id="requester-title" class="text-sm font-semibold">Requester</h2>
                    <div class="mt-3 flex items-center gap-3">
                        <span
                            class="grid size-10 shrink-0 place-items-center rounded-full bg-[#f8e0de] text-sm font-semibold text-[#a73730]">
                            {{ collect(preg_split('/\s+/', trim($req->requester->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('') }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-[#0e1a4a]">{{ $req->requester->name }}</p>
                            <p class="mt-0.5 text-xs text-[#5b6478]">
                                Member since {{ \Illuminate\Support\Carbon::parse($req->requester->member_since)->format('M Y') }}
                            </p>
                        </div>
                    </div>
                    <dl class="mt-4 grid gap-x-4 gap-y-3 text-xs sm:grid-cols-2">
                        <div>
                            <dt class="text-[#687287]">Student ID</dt>
                            <dd class="mt-1 break-words font-medium text-[#0e1a4a]">
                                {{ $req->requester->student_id ?: '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[#687287]">Email</dt>
                            <dd class="mt-1 break-words font-medium text-[#0e1a4a]">
                                {{ $req->requester->email ?: '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[#687287]">Usual pickup point</dt>
                            <dd class="mt-1 break-words font-medium text-[#0e1a4a]">
                                {{ $req->requester->campus_pickup_point ?: '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[#687287]">Phone</dt>
                            <dd class="mt-1 break-words font-medium text-[#0e1a4a]">
                                {{ $req->requester->phone_number ?: '—' }}
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>

            <aside class="grid min-w-0 gap-4">
                @if ($req->status === 'Pending')
                    <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="borrower-history-title">
                    <h2 id="borrower-history-title" class="text-sm font-semibold">Borrower history</h2>
                    <p class="mt-1 text-[11px] text-[#5b6478]">Visible only while you decide on this request.</p>

                    <dl class="mt-3 grid grid-cols-2 overflow-hidden rounded-md border border-[#e2e5ee]">
                        <div class="border-b border-r border-[#e2e5ee] p-2.5">
                            <dt class="text-[10px] text-[#687287]">Past borrowings</dt>
                            <dd class="mt-0.5 text-sm font-semibold text-[#0e1a4a]">
                                {{ $borrowerHistory['past_borrowings'] }}
                            </dd>
                        </div>
                        <div class="border-b border-[#e2e5ee] p-2.5">
                            <dt class="text-[10px] text-[#687287]">Late returns</dt>
                            <dd
                                class="mt-0.5 text-sm font-semibold {{ $borrowerHistory['late_returns'] ? 'text-[#bd342a]' : 'text-[#0e1a4a]' }}">
                                {{ $borrowerHistory['late_returns'] }}
                            </dd>
                        </div>
                        @foreach ($ratingMetrics as [$label, $rating])
                            <div
                                class="{{ $loop->iteration <= 2 ? 'border-b' : '' }} {{ $loop->odd ? 'border-r' : '' }} border-[#e2e5ee] p-2.5">
                                <dt class="text-[10px] text-[#687287]">{{ $label }}</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-[#0e1a4a]">{{ $rating }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <h3 class="mt-4 text-xs font-semibold">Reviews from owners</h3>
                    <div class="mt-2 divide-y divide-[#e2e5ee]">
                        @forelse ($borrowerHistory['reviews'] as $review)
                            <article class="py-3 first:pt-0 last:pb-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-xs font-medium text-[#0e1a4a]">{{ $review->author->name }}</p>
                                    <span class="shrink-0 text-[10px] text-[#5b6478]">
                                        {{ $review->created_at->format('j M Y') }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs tracking-wide" aria-label="{{ $review->rating }} out of 5 stars">
                                    <span class="text-[#e99a00]">{{ str_repeat('★', (int) $review->rating) }}</span><span
                                        class="text-[#d8deeb]">{{ str_repeat('★', 5 - (int) $review->rating) }}</span>
                                </p>
                                <p class="mt-1 text-[10px] leading-relaxed text-[#5b6478]">
                                    Communication {{ $review->communication_rating ?: '—' }} &middot;
                                    Punctuality {{ $review->punctuality_rating ?: '—' }} &middot;
                                    Condition {{ $review->returned_condition_rating ?: '—' }}
                                </p>
                                @if ($review->review_text)
                                    <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-[#0e1a4a]">
                                        {{ $review->review_text }}
                                    </p>
                                @endif
                            </article>
                        @empty
                            <p class="py-3 text-xs text-[#5b6478]">No reviews from owners yet.</p>
                        @endforelse
                    </div>
                    </section>
                @endif

                <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                    aria-labelledby="decision-title">
                    <h2 id="decision-title" class="text-sm font-semibold">Decision</h2>
                    @if ($req->status === 'Pending')
                        <form method="POST" action="{{ route('requests.accept', $req) }}" class="mt-3">
                            @csrf
                            <button type="submit"
                                class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-md bg-[#2146d0] px-4 text-sm font-medium text-white hover:bg-[#1b3db7]">
                                <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                    stroke-width="1.6" aria-hidden="true">
                                    <path d="m3 8 3 3 7-7" />
                                </svg>
                                Accept request
                            </button>
                        </form>
                        <form method="POST" action="{{ route('requests.reject', $req) }}"
                            onsubmit="return confirm('Reject this request?')" class="mt-2">
                            @csrf
                            <button type="submit"
                                class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-md border border-[#d8deeb] bg-white px-4 text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                                <svg class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                    stroke-width="1.5" aria-hidden="true">
                                    <path d="m4 4 8 8m0-8-8 8" />
                                </svg>
                                Reject
                            </button>
                        </form>
                        <p class="mt-2 text-[10px] leading-relaxed text-[#5b6478]">
                            If you leave without deciding, the request stays Pending.
                        </p>
                    @elseif ($req->status === 'Accepted')
                        <p class="mt-3 text-xs leading-relaxed text-[#5b6478]">
                            You accepted this request.
                            @if ($transaction)
                                <a href="{{ route('transactions.show', $transaction) }}"
                                    class="font-medium text-[#2146d0] hover:underline">View transaction</a>
                            @endif
                        </p>
                    @elseif ($req->status === 'Rejected')
                        <p class="mt-3 text-xs text-[#5b6478]">
                            You rejected this request.
                            @if ($req->rejection_reason)
                                Reason: {{ $req->rejection_reason }}
                            @endif
                        </p>
                    @else
                        <p class="mt-3 text-xs text-[#5b6478]">The requester cancelled this request.</p>
                    @endif

                    <div class="mt-4 border-t border-[#e2e5ee] pt-3">
                        @if ($isBorrowerBlocked)
                            <form method="POST" action="{{ route('blacklist.destroy', $req->requester_id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center gap-2 text-xs font-medium text-[#5b6478] hover:text-[#0e1a4a]">
                                    <x-icon name="ban" class="size-4" />
                                    Remove borrower block
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('blacklist.store', $req->requester_id) }}"
                                onsubmit="return confirm(@js('Block ' . $req->requester->name . ' from requesting your items?'))">
                                @csrf
                                <button type="submit"
                                    class="inline-flex items-center gap-2 text-xs font-medium text-[#bd342a] hover:text-[#982820]">
                                    <x-icon name="ban" class="size-4" />
                                    Block borrower
                                </button>
                            </form>
                        @endif
                    </div>
                </section>
            </aside>
        </div>
    </div>
</x-layouts.app>
