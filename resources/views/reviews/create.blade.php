<x-layouts.app title="Rating & Review - Circlo">
    <a href="{{ route('transactions.index', ['tab' => 'completed']) }}"
        class="text-sm text-slate-500 hover:text-slate-800">&larr; Back to My Transactions</a>
    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight mt-2 mb-6">Rating &amp; Review</h1>

    {{-- UI-16 Rating & Review Page --}}
    <div class="grid gap-6 md:grid-cols-3 max-w-5xl">
        <div class="md:col-span-2 space-y-6">
            <div class="bg-white rounded-xl shadow p-4 flex items-center gap-4">
                @if ($listing->photos->first())
                    <img src="{{ route('photos.show', $listing->photos->first()->id) }}" alt="{{ $listing->item_name }}"
                        class="w-16 h-16 rounded-lg object-cover">
                @else
                    <div class="w-16 h-16 rounded-lg bg-slate-200"></div>
                @endif
                <div class="min-w-0">
                    <p class="font-semibold">{{ $listing->item_name }}</p>
                    <p class="text-sm text-slate-500">
                        {{ $isBorrower ? 'You borrowed from ' . $other->name : 'You lent to ' . $other->name }}
                        &middot; {{ $transaction->start_date->format('j M') }} -
                        {{ $transaction->end_date->format('j M Y') }}
                    </p>
                </div>
            </div>

            @if ($first === null)
                <div class="bg-white rounded-xl shadow p-8 text-center text-slate-500">
                    You have already reviewed everything for this transaction. Thank you!
                </div>
            @else
                <form method="POST" action="{{ route('reviews.store', $transaction) }}"
                    class="bg-white rounded-xl shadow p-6">
                    @csrf

                    {{-- what is being reviewed --}}
                    <p class="text-sm font-medium mb-2">What do you want to review?</p>
                    <div class="flex flex-wrap gap-3 mb-1">
                        @foreach ($allowed as $type)
                            @php $done = $mine->has($type); @endphp
                            <label
                                class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm {{ $done ? 'bg-slate-50 text-slate-400' : 'cursor-pointer hover:bg-slate-50' }}">
                                <input type="radio" name="type" value="{{ $type }}"
                                    @disabled($done) @checked(old('type', $first) === $type && !$done)>
                                {{ $type === 'item' ? 'The item (' . $listing->item_name . ')' : 'The ' . ($isBorrower ? 'owner' : 'borrower') . ' (' . $other->name . ')' }}
                                @if ($done)
                                    <span class="text-xs">already reviewed</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                    @error('type')
                        <p class="text-red-600 text-sm mb-2">{{ $message }}</p>
                    @enderror

                    {{-- overall star rating --}}
                    <p class="text-sm font-medium mt-4 mb-1">Your rating</p>
                    <div class="flex flex-row-reverse justify-end gap-1 mb-1">
                        @for ($i = 5; $i >= 1; $i--)
                            <input type="radio" id="rating-{{ $i }}" name="rating"
                                value="{{ $i }}" class="peer sr-only" @checked((int) old('rating') === $i)>
                            <label for="rating-{{ $i }}"
                                title="{{ $i }} {{ Str::plural('star', $i) }}"
                                class="cursor-pointer text-4xl leading-none text-slate-300 peer-checked:text-amber-400 peer-focus-visible:outline">&#9733;</label>
                        @endfor
                    </div>
                    @error('rating')
                        <p class="text-red-600 text-sm mb-2">{{ $message }}</p>
                    @enderror

                    {{-- optional detail ratings, shown for the chosen target --}}
                    <div data-for="item" class="hidden grid gap-x-4 sm:grid-cols-2 mt-4">
                        <x-select label="Item condition (optional)" name="item_condition_rating" :options="[
                            5 => '5 - Excellent',
                            4 => '4 - Good',
                            3 => '3 - Fair',
                            2 => '2 - Poor',
                            1 => '1 - Bad',
                        ]"
                            placeholder="Skip" />
                    </div>
                    <div data-for="user" class="hidden grid gap-x-4 sm:grid-cols-2 mt-4">
                        <x-select label="Communication (optional)" name="communication_rating" :options="[
                            5 => '5 - Excellent',
                            4 => '4 - Good',
                            3 => '3 - Fair',
                            2 => '2 - Poor',
                            1 => '1 - Bad',
                        ]"
                            placeholder="Skip" />
                        <x-select label="Punctuality (optional)" name="punctuality_rating" :options="[
                            5 => '5 - Excellent',
                            4 => '4 - Good',
                            3 => '3 - Fair',
                            2 => '2 - Poor',
                            1 => '1 - Bad',
                        ]"
                            placeholder="Skip" />
                        @unless ($isBorrower)
                            <x-select label="Condition of the returned item (optional)" name="returned_condition_rating"
                                :options="[
                                    5 => '5 - Like before',
                                    4 => '4 - Minor wear',
                                    3 => '3 - Noticeable wear',
                                    2 => '2 - Damaged',
                                    1 => '1 - Badly damaged',
                                ]" placeholder="Skip" />
                        @endunless
                    </div>

                    <div class="mt-4">
                        <x-textarea label="Write a review (optional)" name="review_text" :rows="4" />
                    </div>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row">
                        <a href="{{ route('transactions.index', ['tab' => 'completed']) }}"
                            class="px-4 py-2 border rounded-lg text-center hover:bg-slate-50 sm:order-2">Cancel</a>
                        <x-button type="submit" class="sm:order-1">Submit Review</x-button>
                    </div>
                </form>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow p-6 h-fit">
            <h2 class="font-semibold mb-3">Your reviews for this transaction</h2>
            @forelse ($mine as $type => $r)
                <div class="mb-3 text-sm">
                    <p class="font-medium">{{ $type === 'item' ? 'Item review' : 'Review of ' . $other->name }}</p>
                    <p class="text-amber-500">{{ str_repeat('★', $r->rating) }}<span
                            class="text-slate-300">{{ str_repeat('★', 5 - $r->rating) }}</span></p>
                    @if ($r->returned_condition_rating)
                        <p class="text-slate-600">Returned item condition: {{ $r->returned_condition_rating }}/5</p>
                    @endif
                    @if ($r->review_text)
                        <p class="text-slate-600 whitespace-pre-line">{{ $r->review_text }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">You have not written a review yet.</p>
            @endforelse
        </div>
    </div>

    <script>
        (function() {
            var radios = document.querySelectorAll('input[name="type"]');

            function sync() {
                var chosen = document.querySelector('input[name="type"]:checked');
                document.querySelectorAll('[data-for]').forEach(function(el) {
                    el.classList.toggle('hidden', !chosen || el.dataset.for !== chosen.value);
                });
            }
            radios.forEach(function(r) {
                r.addEventListener('change', sync);
            });
            sync();
        })();
    </script>
</x-layouts.app>
