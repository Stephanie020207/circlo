@php
    $hasReturn = $itemReturn !== null;
    $hasBorrowed = $transaction->start_date->lte(today());
    $hasConfirmation = $transaction->status === 'Completed';
    $activeStep = $hasConfirmation ? null : (! $hasBorrowed ? 1 : (! $hasReturn ? 2 : 3));
    $timelineSteps = [
        ['label' => 'Requested', 'detail' => $sr->created_at->format('j M'), 'complete' => true],
        [
            'label' => 'Borrowed',
            'detail' => $transaction->start_date->format('j M'),
            'complete' => $hasBorrowed,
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
            'detail' => $hasConfirmation && $itemReturn?->confirmed_at
                ? $itemReturn->confirmed_at->format('j M')
                : '—',
            'complete' => $hasConfirmation,
        ],
    ];
@endphp

<x-layouts.app title="Confirm return - Circlo">
    <div class="mx-auto max-w-[920px]">
        <a href="{{ route('transactions.show', $transaction) }}"
            class="inline-flex items-center gap-1.5 text-sm text-[#5b6478] hover:text-[#0e1a4a]">
            <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                aria-hidden="true">
                <path d="M10 3 5 8l5 5M5 8h9" />
            </svg>
            Back to transaction
        </a>

        <div class="mt-4">
            <h1 class="text-2xl font-semibold sm:text-3xl">Confirm return</h1>
            <p class="mt-1 text-sm text-[#5b6478]">
                {{ $listing->item_name }}, borrowed by {{ $sr->requester->name }}
            </p>
        </div>

        @if (session('error'))
            <div class="mt-4 rounded-md border border-[#f3cdca] bg-[#fff0ee] px-4 py-3 text-sm text-[#bd342a]" role="alert">
                {{ session('error') }}
            </div>
        @endif

        <section class="mt-5 rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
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
                            <span class="relative z-10 grid size-6 shrink-0 place-items-center rounded-full border {{ $markerClass }}">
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
                                @php
                                    $progressWidth = $step['complete']
                                        ? ($activeStep === $index + 1 ? 'w-1/2' : 'w-full')
                                        : 'w-0';
                                @endphp
                                <span class="absolute left-6 right-0 top-3 h-px bg-[#e2e5ee]">
                                    <span class="block h-full {{ $progressWidth }} bg-[#2146d0]"></span>
                                </span>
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

        <div class="mt-4 grid items-stretch gap-4 lg:grid-cols-[minmax(0,1.35fr)_minmax(280px,0.9fr)]">
            <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                aria-labelledby="return-summary-title">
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
                        <h2 id="return-summary-title" class="truncate text-sm font-semibold">{{ $listing->item_name }}</h2>
                        <p class="mt-0.5 truncate text-xs text-[#5b6478]">Borrowed by {{ $sr->requester->name }}</p>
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
                        <dt class="text-[#687287]">Due date</dt>
                        <dd class="mt-1 font-medium text-[#0e1a4a]">{{ $transaction->end_date->format('j M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#687287]">Returned on</dt>
                        <dd class="mt-1 font-medium text-[#0e1a4a]">
                            {{ $hasReturn ? $itemReturn->return_date->format('j M Y') : 'Not returned yet' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[#687287]">Timeliness</dt>
                        <dd class="mt-1">
                            @if ($hasReturn)
                                <span class="inline-flex h-6 items-center gap-1.5 rounded-full {{ $itemReturn->is_late ? 'bg-[#fff0ee] text-[#bd342a]' : 'bg-[#e5f4ed] text-[#27734d]' }} px-2.5 text-xs font-medium">
                                    <span class="size-1.5 rounded-full {{ $itemReturn->is_late ? 'bg-[#bd342a]' : 'bg-[#27734d]' }}"></span>
                                    {{ $itemReturn->is_late ? 'Late' : 'On time' }}
                                </span>
                            @else
                                <span class="font-medium text-[#687287]">—</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5"
                aria-labelledby="return-action-title">
                @if (! $hasReturn)
                    <div class="flex items-start gap-3 rounded-md border border-[#f1d8a8] bg-[#fff4dd] px-3.5 py-3 text-sm">
                        <svg class="mt-0.5 size-4 shrink-0 text-[#a66a00]" viewBox="0 0 16 16" fill="none"
                            stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                            <path d="M8 1.5 14.5 13h-13L8 1.5Z" />
                            <path d="M8 5.5v3.2m0 1.6v.2" />
                        </svg>
                        <div>
                            <h2 id="return-action-title" class="font-medium text-[#8a5a00]">
                                {{ $sr->requester->name }} has not returned this item yet
                            </h2>
                            <p class="mt-1 text-[#0e1a4a]">
                                You can confirm the return after {{ $sr->requester->name }} marks it as returned. It is due on {{ $transaction->end_date->format('j M Y') }}.
                            </p>
                        </div>
                    </div>
                @elseif ($transaction->status === 'Active' && $itemReturn->status === 'Awaiting Confirmation')
                    <h2 id="return-action-title" class="text-sm font-semibold">Check before confirming</h2>
                    <form method="POST" action="{{ route('returns.confirm', $transaction) }}" class="mt-3">
                        @csrf
                        <div class="grid gap-3">
                            <div>
                                <label for="item_returned" class="flex items-start gap-2.5 text-sm text-[#0e1a4a]">
                                    <input id="item_returned" name="item_returned" type="checkbox" value="yes"
                                        required @checked(old('item_returned'))
                                        aria-invalid="{{ $errors->has('item_returned') ? 'true' : 'false' }}"
                                        class="mt-0.5 size-4 shrink-0 rounded border-[#cfd5e3] accent-[#2146d0]">
                                    <span>The item has been returned to me</span>
                                </label>
                                @error('item_returned')
                                    <p class="ml-6 mt-1 text-xs text-[#bd342a]">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="agreed_condition" class="flex items-start gap-2.5 text-sm text-[#0e1a4a]">
                                    <input id="agreed_condition" name="agreed_condition" type="checkbox" value="yes"
                                        required @checked(old('agreed_condition'))
                                        aria-invalid="{{ $errors->has('agreed_condition') ? 'true' : 'false' }}"
                                        class="mt-0.5 size-4 shrink-0 rounded border-[#cfd5e3] accent-[#2146d0]">
                                    <span>It is in the agreed condition</span>
                                </label>
                                @error('agreed_condition')
                                    <p class="ml-6 mt-1 text-xs text-[#bd342a]">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <button type="submit"
                            class="mt-4 h-10 w-full rounded-md bg-[#2146d0] px-4 text-sm font-medium text-white hover:bg-[#1b3db7]">
                            Confirm return
                        </button>
                    </form>

                    <div class="mt-4 border-t border-[#e2e5ee] pt-3">
                        <button type="button" disabled title="Reporting is not available yet"
                            class="inline-flex cursor-not-allowed items-center gap-1.5 text-sm font-medium text-[#bd342a]"
                            aria-disabled="true">
                            <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                                stroke-width="1.3" aria-hidden="true">
                                <path d="M8 1.5 14.5 13h-13L8 1.5Z" />
                                <path d="M8 5.5v3.2m0 1.6v.2" />
                            </svg>
                            Report a problem
                        </button>
                        <p class="mt-1 text-xs leading-relaxed text-[#687287]">
                            Missing parts or damage? The return stays Awaiting confirmation until an admin resolves it.
                        </p>
                    </div>
                @else
                    <h2 id="return-action-title" class="text-sm font-semibold">Return confirmed</h2>
                    <p class="mt-2 text-sm text-[#5b6478]">
                        You confirmed this return
                        @if ($itemReturn->confirmed_at)
                            on {{ $itemReturn->confirmed_at->format('j M Y') }}
                        @endif.
                    </p>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
