<x-layouts.app title="Incoming Requests - Circlo">
    <div class="mx-auto max-w-[1120px]">
        <h1 class="text-2xl font-semibold sm:text-3xl">Incoming requests</h1>
        <p class="mt-2 max-w-[680px] text-sm leading-relaxed text-[#5b6478] sm:text-base">
            Students who want to borrow or rent your items. Open a request to see the borrower's history before you
            decide.
        </p>

        @if ($requests->isEmpty())
            <section
                class="mt-8 min-h-[280px] rounded-[10px] border border-dashed border-[#cfd5e3] bg-white px-6 py-8 sm:px-10 sm:py-10"
                aria-labelledby="empty-requests-title">
                <span class="grid size-11 place-items-center rounded-md bg-[#f4f5f8] text-[#0e1a4a]">
                    <x-icon name="inbox" class="size-5" />
                </span>
                <h2 id="empty-requests-title" class="mt-4 text-base font-semibold">No requests waiting for you</h2>
                <p class="mt-1.5 max-w-[580px] text-sm leading-relaxed text-[#5b6478]">
                    When someone asks for one of your items, it shows up here. Keep your listings available so
                    students can find them.
                </p>
                <a href="{{ route('listings.index') }}"
                    class="mt-5 inline-flex h-10 items-center rounded-md border border-[#d8deeb] bg-white px-4 text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                    Go to My items
                </a>
            </section>
        @else
            <div class="mt-8 hidden overflow-x-auto rounded-[10px] border border-[#e2e5ee] bg-white lg:block">
                <table class="w-full min-w-[880px] table-fixed border-collapse text-left text-sm">
                    <thead class="bg-[#f8f9fc] text-[#5b6478]">
                        <tr>
                            <th scope="col" class="w-[23%] px-4 py-3 font-medium">Requester</th>
                            <th scope="col" class="w-[21%] px-4 py-3 font-medium">Item</th>
                            <th scope="col" class="w-[27%] px-4 py-3 font-medium">Period</th>
                            <th scope="col" class="w-[13%] px-4 py-3 font-medium">Total</th>
                            <th scope="col" class="w-[16%] px-4 py-3"><span class="sr-only">Action</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $request)
                            @php
                                $requesterInitials = collect(preg_split('/\s+/', trim($request->requester->name)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->join('');
                                $avatarStyles = [
                                    'bg-[#f8e0de] text-[#a73730]',
                                    'bg-[#e9e3f5] text-[#54427c]',
                                    'bg-[#dfe7ff] text-[#2146d0]',
                                ];
                                $avatarStyle = $avatarStyles[$request->requester_id % count($avatarStyles)];
                                $totalPrice = $request->totalPrice();
                            @endphp
                            <tr class="border-t border-[#e2e5ee]">
                                <td class="px-4 py-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span
                                            class="grid size-9 shrink-0 place-items-center rounded-full text-sm font-semibold {{ $avatarStyle }}">
                                            {{ $requesterInitials }}
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-[#0e1a4a]">
                                                {{ $request->requester->name }}
                                            </span>
                                            <span class="mt-0.5 block text-sm text-[#5b6478]">
                                                Requested {{ $request->created_at->format('j M Y') }}
                                            </span>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        @if ($request->itemListing->photos->first())
                                            <img src="{{ route('photos.show', $request->itemListing->photos->first()->id) }}"
                                                alt="" class="size-9 shrink-0 rounded-md bg-[#e2e5ee] object-cover">
                                        @else
                                            <span
                                                class="grid size-9 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                                                <x-icon name="package" class="size-4" />
                                            </span>
                                        @endif
                                        <span class="truncate font-medium text-[#0e1a4a]">
                                            {{ $request->itemListing->item_name }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="font-medium text-[#0e1a4a]">
                                        {{ $request->start_date->format('j M') }} -
                                        {{ $request->end_date->format('j M Y') }}
                                    </span>
                                    <span class="text-[#5b6478]">
                                        &middot; {{ $request->days() }}
                                        {{ \Illuminate\Support\Str::plural('day', $request->days()) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-medium text-[#0e1a4a] whitespace-nowrap">
                                    {{ $totalPrice > 0 ? 'Rp ' . number_format($totalPrice, 0, ',', '.') : 'Free' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('requests.show', $request) }}"
                                        class="inline-flex h-9 items-center justify-center whitespace-nowrap rounded-md bg-[#2146d0] px-3 text-sm font-medium text-white hover:bg-[#1b3db7]">
                                        Review request
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5 grid gap-3 lg:hidden">
                @foreach ($requests as $request)
                    @php
                        $requesterInitials = collect(preg_split('/\s+/', trim($request->requester->name)))
                            ->filter()
                            ->take(2)
                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->join('');
                        $avatarStyles = [
                            'bg-[#f8e0de] text-[#a73730]',
                            'bg-[#e9e3f5] text-[#54427c]',
                            'bg-[#dfe7ff] text-[#2146d0]',
                        ];
                        $avatarStyle = $avatarStyles[$request->requester_id % count($avatarStyles)];
                        $totalPrice = $request->totalPrice();
                    @endphp
                    <article class="rounded-[10px] border border-[#e2e5ee] bg-white p-4">
                        <div class="flex items-center gap-3">
                            <span
                                class="grid size-10 shrink-0 place-items-center rounded-full text-sm font-semibold {{ $avatarStyle }}">
                                {{ $requesterInitials }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-[#0e1a4a]">{{ $request->requester->name }}</p>
                                <p class="mt-0.5 text-xs text-[#5b6478]">
                                    Requested {{ $request->created_at->format('j M Y') }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center gap-3">
                            @if ($request->itemListing->photos->first())
                                <img src="{{ route('photos.show', $request->itemListing->photos->first()->id) }}"
                                    alt="" class="size-12 shrink-0 rounded-md bg-[#e2e5ee] object-cover">
                            @else
                                <span
                                    class="grid size-12 shrink-0 place-items-center rounded-md bg-[#f4f5f8] text-[#687287]">
                                    <x-icon name="package" class="size-5" />
                                </span>
                            @endif
                            <p class="min-w-0 truncate text-sm font-semibold text-[#0e1a4a]">
                                {{ $request->itemListing->item_name }}
                            </p>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 border-t border-[#e2e5ee] pt-3 text-sm">
                            <div>
                                <p class="text-xs text-[#687287]">Period</p>
                                <p class="mt-1 font-medium text-[#0e1a4a]">
                                    {{ $request->start_date->format('j M') }} - {{ $request->end_date->format('j M Y') }}
                                </p>
                                <p class="mt-0.5 text-xs text-[#5b6478]">
                                    {{ $request->days() }} {{ \Illuminate\Support\Str::plural('day', $request->days()) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-[#687287]">Total</p>
                                <p class="mt-1 font-medium text-[#0e1a4a]">
                                    {{ $totalPrice > 0 ? 'Rp ' . number_format($totalPrice, 0, ',', '.') : 'Free' }}
                                </p>
                            </div>
                        </div>

                        <a href="{{ route('requests.show', $request) }}"
                            class="mt-4 inline-flex h-10 w-full items-center justify-center rounded-md bg-[#2146d0] px-4 text-sm font-medium text-white hover:bg-[#1b3db7]">
                            Review request
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
