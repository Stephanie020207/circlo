@php
    $selectedType = $first === null ? null : old('type', $first);
    $reviewFields = [
        'item' => [
            ['name' => 'item_condition_rating', 'label' => 'Item condition'],
        ],
        'user' => [
            ['name' => 'communication_rating', 'label' => 'Communication'],
            ['name' => 'punctuality_rating', 'label' => 'Punctuality'],
        ],
    ];

    if (! $isBorrower) {
        $reviewFields['user'][] = ['name' => 'returned_condition_rating', 'label' => 'Condition of the returned item'];
    }

    $intro = $isBorrower
        ? 'Your review helps other students choose what to borrow and from whom.'
        : "Your review appears in {$other->name}'s borrower history for future owners.";
@endphp

<x-layouts.app title="Rate and review - Circlo">
    <div class="mx-auto max-w-[760px]">
        <a href="{{ route('transactions.show', $transaction) }}"
            class="inline-flex items-center gap-1.5 text-sm text-[#5b6478] hover:text-[#0e1a4a]">
            <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"
                aria-hidden="true">
                <path d="M10 3 5 8l5 5M5 8h9" />
            </svg>
            Back to transaction
        </a>

        <div class="mt-4">
            <h1 class="text-2xl font-semibold sm:text-3xl">Rate and review</h1>
            <p class="mt-1 text-sm text-[#5b6478]">{{ $intro }}</p>
        </div>

        <section class="mt-5 flex items-center gap-3 rounded-[10px] border border-[#e2e5ee] bg-white p-4"
            aria-label="Completed transaction">
            @if ($listing->photos->first())
                <img src="{{ route('photos.show', $listing->photos->first()->id) }}" alt="{{ $listing->item_name }}"
                    class="size-12 shrink-0 rounded-md bg-[#e2e5ee] object-cover">
            @else
                <span class="grid size-12 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                    <x-icon name="package" class="size-5" />
                </span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-[#0e1a4a]">{{ $listing->item_name }}</p>
                <p class="mt-0.5 truncate text-xs text-[#5b6478]">
                    {{ $transaction->start_date->format('j M') }} - {{ $transaction->end_date->format('j M Y') }}
                    &middot; {{ $isBorrower ? 'from ' : 'to ' }}{{ $other->name }}
                </p>
                <span class="mt-1 inline-flex h-5 items-center gap-1.5 rounded-full bg-[#e5f4ed] px-2 text-[10px] font-medium text-[#27734d]">
                    <span class="size-1.5 rounded-full bg-[#27734d]"></span>
                    Completed
                </span>
            </div>
        </section>

        @if ($first === null)
            <section class="mt-4 rounded-[10px] border border-[#e2e5ee] bg-white p-5 text-sm text-[#5b6478]">
                You have already reviewed everything for this transaction. Thank you!
            </section>
        @else
            @if ($isBorrower)
                <fieldset class="mt-4">
                    <legend class="sr-only">Choose what to review</legend>
                    <div class="grid gap-2 sm:grid-cols-2" role="radiogroup" aria-label="Choose what to review">
                        @foreach ($allowed as $type)
                            @php
                                $done = $mine->has($type);
                                $isItemReview = $type === 'item';
                                $optionTitle = $isItemReview ? 'Review the item' : 'Review the owner';
                                $optionSubtitle = $isItemReview
                                    ? 'Overall and item condition'
                                    : $other->name . ': overall, communication, punctuality';
                            @endphp
                            <label class="relative block {{ $done ? 'cursor-not-allowed' : 'cursor-pointer' }}">
                                <input type="radio" name="type" value="{{ $type }}"
                                    form="review-form"
                                    @disabled($done) @checked($selectedType === $type && ! $done)
                                    class="peer sr-only">
                                <span class="block rounded-[10px] border border-[#e2e5ee] bg-white p-3 transition-colors peer-checked:border-[#2146d0] peer-checked:bg-[#edf1ff] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#2146d0] {{ $done ? 'text-[#9aa3b5]' : '' }}">
                                    <span class="block text-xs font-semibold text-[#0e1a4a]">
                                        {{ $optionTitle }}
                                        @if ($done)
                                            <span class="ml-1 text-[10px] font-normal text-[#687287]">Already reviewed</span>
                                        @endif
                                    </span>
                                    <span class="mt-1 block text-[11px] text-[#687287]">{{ $optionSubtitle }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                @error('type')
                    <p class="mt-1 text-xs text-[#bd342a]">{{ $message }}</p>
                @enderror
            @endif

            <form method="POST" action="{{ route('reviews.store', $transaction) }}"
                id="review-form"
                class="mt-4 rounded-[10px] border border-[#e2e5ee] bg-white p-4 sm:p-5">
                @csrf
                @unless ($isBorrower)
                    <input type="hidden" name="type" value="user">
                @endunless
                @error('type')
                    <p class="mb-3 text-xs text-[#bd342a]">{{ $message }}</p>
                @enderror

                <h2 id="review-prompt"
                    data-item-prompt="How was {{ $listing->item_name }}?"
                    data-user-prompt="How was {{ $other->name }} as a {{ $isBorrower ? 'owner' : 'borrower' }}?"
                    class="text-sm font-semibold text-[#0e1a4a]">
                    @if ($selectedType === 'item')
                        How was {{ $listing->item_name }}?
                    @else
                        How was {{ $other->name }} as a {{ $isBorrower ? 'owner' : 'borrower' }}?
                    @endif
                </h2>

                <div class="mt-3 grid gap-x-4 gap-y-4 sm:grid-cols-2">
                    <fieldset>
                        <legend class="text-[11px] font-medium text-[#0e1a4a]">Overall</legend>
                        <div class="mt-1.5 flex flex-row-reverse justify-end gap-1"
                            role="radiogroup" aria-label="Overall">
                            @for ($ratingValue = 5; $ratingValue >= 1; $ratingValue--)
                                @php
                                    $inputId = 'overall-rating-' . $ratingValue;
                                @endphp
                                <input id="{{ $inputId }}" name="rating" type="radio"
                                    value="{{ $ratingValue }}" required
                                    @checked((int) old('rating') === $ratingValue)
                                    @disabled($selectedType === null)
                                    aria-invalid="{{ $errors->has('rating') ? 'true' : 'false' }}"
                                    class="peer sr-only">
                                <label for="{{ $inputId }}"
                                    title="{{ $ratingValue }} {{ \Illuminate\Support\Str::plural('star', $ratingValue) }}"
                                    class="cursor-pointer text-[#c3ccdc] transition-colors hover:text-[#e3a600] peer-checked:text-[#e3a600] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#2146d0]">
                                    <span class="sr-only">{{ $ratingValue }} stars</span>
                                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor"
                                        aria-hidden="true">
                                        <path
                                            d="m10 1.8 2.45 4.97 5.48.8-3.96 3.86.94 5.46L10 14.31l-4.91 2.58.94-5.46-3.96-3.86 5.48-.8L10 1.8Z" />
                                    </svg>
                                </label>
                            @endfor
                        </div>
                        @error('rating')
                            <p class="mt-1 text-xs text-[#bd342a]">{{ $message }}</p>
                        @enderror
                    </fieldset>

                @foreach ($allowed as $reviewType)
                    <div data-for="{{ $reviewType }}"
                        style="display: {{ $selectedType === $reviewType ? 'contents' : 'none' }};">
                        @foreach ($reviewFields[$reviewType] as $field)
                            <fieldset>
                                <legend class="text-[11px] font-medium text-[#0e1a4a]">{{ $field['label'] }}</legend>
                                <div class="mt-1.5 flex flex-row-reverse justify-end gap-1"
                                    role="radiogroup" aria-label="{{ $field['label'] }}">
                                    @for ($ratingValue = 5; $ratingValue >= 1; $ratingValue--)
                                        @php
                                            $inputId = $reviewType . '-' . $field['name'] . '-' . $ratingValue;
                                        @endphp
                                        <input id="{{ $inputId }}" name="{{ $field['name'] }}" type="radio"
                                            value="{{ $ratingValue }}" required
                                            @checked((int) old($field['name']) === $ratingValue)
                                            @disabled($selectedType !== $reviewType)
                                            aria-invalid="{{ $errors->has($field['name']) ? 'true' : 'false' }}"
                                            class="peer sr-only">
                                        <label for="{{ $inputId }}"
                                            title="{{ $ratingValue }} {{ \Illuminate\Support\Str::plural('star', $ratingValue) }}"
                                            class="cursor-pointer text-[#c3ccdc] transition-colors hover:text-[#e3a600] peer-checked:text-[#e3a600] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#2146d0]">
                                            <span class="sr-only">{{ $ratingValue }} stars</span>
                                            <svg class="size-5" viewBox="0 0 20 20" fill="currentColor"
                                                aria-hidden="true">
                                                <path
                                                    d="m10 1.8 2.45 4.97 5.48.8-3.96 3.86.94 5.46L10 14.31l-4.91 2.58.94-5.46-3.96-3.86 5.48-.8L10 1.8Z" />
                                            </svg>
                                        </label>
                                    @endfor
                                </div>
                                @error($field['name'])
                                    <p class="mt-1 text-xs text-[#bd342a]">{{ $message }}</p>
                                @enderror
                            </fieldset>
                        @endforeach
                    </div>
                @endforeach
                </div>

                <div class="mt-4">
                    <label for="review_text" class="flex items-center justify-between text-[11px] font-medium text-[#0e1a4a]">
                        <span>Your review</span>
                        <span class="font-normal text-[#687287]">Optional</span>
                    </label>
                    <textarea id="review_text" name="review_text" rows="4" maxlength="1000"
                        aria-invalid="{{ $errors->has('review_text') ? 'true' : 'false' }}"
                        class="mt-1.5 w-full resize-y rounded-md border border-[#e2e5ee] px-3 py-2 text-sm text-[#0e1a4a] outline-none focus:border-[#2146d0] focus:ring-2 focus:ring-[#2146d0]/15">{{ old('review_text') }}</textarea>
                    @error('review_text')
                        <p class="mt-1 text-xs text-[#bd342a]">{{ $message }}</p>
                    @enderror
                    <p class="mt-1.5 text-[10px] text-[#687287]">
                        What went well, and anything the next person should know.
                    </p>
                </div>

                <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <a href="{{ route('transactions.show', $transaction) }}"
                        class="inline-flex h-9 items-center justify-center rounded-md border border-[#e2e5ee] px-3 text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                        Cancel
                    </a>
                    <button type="submit"
                        class="inline-flex h-9 items-center justify-center rounded-md bg-[#2146d0] px-3 text-sm font-medium text-white hover:bg-[#1b3db7]">
                        Submit review
                    </button>
                </div>
            </form>
        @endif
    </div>

    <script>
        (function() {
            var typeInputs = document.querySelectorAll('input[name="type"]');

            function syncReviewFields() {
                var selectedType = document.querySelector('input[name="type"]:checked') ||
                    document.querySelector('input[name="type"][type="hidden"]');

                document.querySelectorAll('[data-for]').forEach(function(group) {
                    var isSelected = selectedType && group.dataset.for === selectedType.value;
                    group.style.display = isSelected ? 'contents' : 'none';
                    group.querySelectorAll('input').forEach(function(input) {
                        input.disabled = !isSelected;
                    });
                });

                document.querySelectorAll('input[name="rating"]').forEach(function(input) {
                    input.disabled = !selectedType;
                });

                var prompt = document.getElementById('review-prompt');
                if (prompt && selectedType) {
                    prompt.textContent = selectedType.value === 'item'
                        ? prompt.dataset.itemPrompt
                        : prompt.dataset.userPrompt;
                }
            }

            typeInputs.forEach(function(input) {
                input.addEventListener('change', syncReviewFields);
            });
            syncReviewFields();
        })();
    </script>
</x-layouts.app>
