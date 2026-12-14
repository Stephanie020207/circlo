@php
    use App\Models\Review;
    use App\Models\SharingRequest;
    use App\Models\Transaction;

    $uid = $student->id;

    // Same counting rules as the My transactions tabs
    $mine = fn(string $status) => Transaction::where('status', $status)
        ->whereHas(
            'sharingRequest',
            fn($q) => $q->where(
                fn($w) => $w
                    ->where('requester_id', $uid)
                    ->orWhereHas('itemListing', fn($l) => $l->where('owner_id', $uid)),
            ),
        )
        ->count();

    $stats = [
        'pending' => ['Pending', SharingRequest::where('requester_id', $uid)->where('status', 'Pending')->count()],
        'active' => ['Active', $mine('Active')],
        'completed' => ['Completed', $mine('Completed')],
    ];

    $received = Review::where('review_type', 'user')->where('reviewed_account_id', $uid);
    $reviewCount = (clone $received)->count();
    $average = (float) (clone $received)->avg('rating');
    $reviews = $received
        ->with(['author:id,name', 'transaction.sharingRequest:id,requester_id'])
        ->latest()
        ->limit(10)
        ->get();

    // Which role this student had in the loan being reviewed
    $roleOf = fn($r) => (int) $r->transaction->sharingRequest->requester_id === (int) $uid ? 'borrower' : 'owner';
    $roles = $reviews->map($roleOf)->unique()->sortDesc()->implode(' and ');

    $initials = fn(string $name) => collect(preg_split('/\s+/', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->join('');

    $status = $student->account_status ?? 'Active';
    $since = \Illuminate\Support\Carbon::parse($student->member_since ?? $student->created_at)->format('M Y');
    $card = 'rounded-[10px] border border-[#e2e5ee] bg-white p-6';
@endphp

<x-layouts.app title="Profile - Circlo">
    <div class="max-w-[1080px]">
        <div class="flex items-center justify-between gap-4">
            <h1 class="text-3xl font-semibold sm:text-4xl">Profile</h1>
            <a href="{{ route('profile.edit') }}"
                class="rounded-md border border-[#e2e5ee] bg-white px-4 py-2.5 text-[15px] font-medium hover:border-[#c9cfe4] focus-visible:outline-2 focus-visible:outline-[#2146d0]">
                Edit profile
            </a>
        </div>

        <div class="mt-7 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
            <div class="grid gap-6">
                {{-- Identity and counts --}}
                <section class="{{ $card }}">
                    <div class="flex items-center gap-5">
                        <span
                            class="grid size-[72px] shrink-0 place-items-center rounded-full bg-[#dde3fa] text-2xl font-semibold text-[#2146d0]">{{ $initials($student->name) }}</span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h2 class="break-words text-2xl font-semibold">{{ $student->name }}</h2>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[13px] font-medium {{ $status === 'Active' ? 'bg-[#e4f4ec] text-[#12734c]' : 'bg-[#fbecea] text-[#b9322a]' }}">
                                    <span class="size-1.5 rounded-full bg-current"></span>{{ $status }}
                                </span>
                            </div>
                            <p class="mt-1 text-[15px] text-[#5b6478]">Student ID {{ $student->student_id }} &middot;
                                Member since {{ $since }}</p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-3 divide-x divide-[#e2e5ee] rounded-md border border-[#e2e5ee]">
                        @foreach ($stats as $tab => [$label, $count])
                            <a href="{{ route('transactions.index', ['tab' => $tab]) }}"
                                class="px-4 py-3 hover:bg-[#f4f5f8] focus-visible:outline-2 focus-visible:outline-[#2146d0]">
                                <span class="block text-2xl font-semibold">{{ $count }}</span>
                                <span class="text-sm text-[#5b6478]">{{ $label }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>

                {{-- Details --}}
                <section class="{{ $card }}">
                    <h2 class="text-lg font-semibold">Details</h2>
                    <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        @foreach (['Email' => $student->email, 'Phone' => $student->phone_number, 'Campus pickup point' => $student->campus_pickup_point, 'Account status' => $status] as $label => $value)
                            <div class="min-w-0">
                                <dt class="text-sm text-[#5b6478]">{{ $label }}</dt>
                                <dd class="mt-0.5 break-words text-[15px] {{ $value ? '' : 'text-[#5b6478]' }}">
                                    {{ $value ?: 'Not added yet' }}</dd>
                            </div>
                        @endforeach
                        <div class="min-w-0">
                            <dt class="text-sm text-[#5b6478]">About</dt>
                            <dd
                                class="mt-0.5 whitespace-pre-line break-words text-[15px] leading-relaxed {{ $student->about ? '' : 'text-[#5b6478]' }}">
                                {{ $student->about ?: 'Not added yet' }}</dd>
                        </div>
                    </dl>
                </section>
            </div>

            {{-- Reviews received --}}
            <aside class="{{ $card }}">
                <h2 class="text-lg font-semibold">Reviews received</h2>

                @if ($reviewCount === 0)
                    <p class="mt-3 text-[15px] text-[#5b6478]">No reviews yet. They appear after a completed loan.</p>
                @else
                    <div class="mt-3 flex items-center gap-4 border-b border-[#e2e5ee] pb-5">
                        <span class="text-5xl font-semibold">{{ number_format($average, 1) }}</span>
                        <div>
                            <span class="relative inline-block whitespace-nowrap text-xl leading-none text-[#d3d8ea]"
                                role="img" aria-label="{{ number_format($average, 1) }} out of 5 stars">★★★★★<span
                                    class="absolute left-0 top-0 overflow-hidden text-[#d9981e]"
                                    style="width: {{ $average * 20 }}%">★★★★★</span></span>
                            <p class="mt-1 text-sm text-[#5b6478]">{{ $reviewCount }}
                                {{ \Illuminate\Support\Str::plural('review', $reviewCount) }} as {{ $roles }}
                            </p>
                        </div>
                    </div>

                    <ul class="divide-y divide-[#e2e5ee]">
                        @foreach ($reviews as $r)
                            @php
                                $role = $roleOf($r);
                                $meta = collect([
                                    'As ' . $role,
                                    $r->communication_rating ? "Communication {$r->communication_rating}/5" : null,
                                    $r->punctuality_rating ? "Punctuality {$r->punctuality_rating}/5" : null,
                                    $r->returned_condition_rating
                                        ? "Returned condition {$r->returned_condition_rating}/5"
                                        : null,
                                ])
                                    ->filter()
                                    ->implode(' · ');
                            @endphp
                            <li class="py-5 last:pb-0">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="grid size-8 shrink-0 place-items-center rounded-full bg-[#e6e6f5] text-xs font-semibold text-[#3b3f7a]">{{ $initials($r->author->name) }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-medium">{{ $r->author->name }}</p>
                                        <p class="text-sm text-[#5b6478]">{{ $r->created_at->format('j M Y') }}</p>
                                    </div>
                                    <span class="shrink-0 text-[#d9981e]" role="img"
                                        aria-label="{{ $r->rating }} out of 5 stars">{{ str_repeat('★', $r->rating) }}<span
                                            class="text-[#d3d8ea]">{{ str_repeat('★', 5 - $r->rating) }}</span></span>
                                </div>
                                <p class="mt-3 text-[13px] leading-relaxed text-[#5b6478]">{{ $meta }}</p>
                                @if ($r->review_text)
                                    <p class="mt-2 break-words text-[15px] leading-relaxed">{{ $r->review_text }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.app>
