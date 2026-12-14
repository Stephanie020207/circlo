<x-layouts.app title="Blocked borrowers - Circlo">
    <div class="mx-auto max-w-[1080px]">
        <h1 class="text-2xl font-semibold sm:text-3xl">Blocked borrowers</h1>
        <p class="mt-1 max-w-[680px] text-sm leading-relaxed text-[#5b6478]">
            Students you have blocked cannot send requests for your items. Only you can see this list, and blocked students are not told.
        </p>

        <section class="mt-7 overflow-hidden rounded-[10px] border border-[#e2e5ee] bg-white"
            aria-label="Blocked borrowers">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] table-fixed text-left">
                    <caption class="sr-only">Blocked borrowers, their reasons, and the date they were blocked</caption>
                    <colgroup>
                        <col class="w-[22%]">
                        <col class="w-[48%]">
                        <col class="w-[18%]">
                        <col class="w-[12%]">
                    </colgroup>
                    <thead class="bg-[#f8f9fc] text-sm text-[#5b6478]">
                        <tr>
                            <th scope="col" class="border-b border-[#e2e5ee] px-4 py-3 font-medium">Name</th>
                            <th scope="col" class="border-b border-[#e2e5ee] px-4 py-3 font-medium">Reason</th>
                            <th scope="col" class="border-b border-[#e2e5ee] px-4 py-3 font-medium">Date blocked</th>
                            <th scope="col" class="border-b border-[#e2e5ee] px-4 py-3">
                                <span class="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e2e5ee] text-sm text-[#0e1a4a]">
                        @forelse ($blocked as $block)
                            @php
                                $nameParts = collect(preg_split('/\s+/', trim($block->blockedUser->name)))
                                    ->filter()
                                    ->take(2);
                                $initials = $nameParts
                                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->join('');
                            @endphp
                            <tr>
                                <td class="px-4 py-4">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span
                                            class="grid size-9 shrink-0 place-items-center rounded-full bg-[#e8e2f2] text-xs font-semibold text-[#594b85]">
                                            {{ $initials }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium">{{ $block->blockedUser->name }}</p>
                                            <p class="mt-0.5 truncate text-xs text-[#5b6478]">
                                                {{ $block->blockedUser->student_id ?: '—' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="break-words px-4 py-4 text-[#0e1a4a]">
                                    {{ $block->reason ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    {{ $block->created_at->format('j M Y') }}
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <form method="POST" action="{{ route('blacklist.destroy', $block->blocked_user_id) }}"
                                        onsubmit="return confirm(@js('Unblock ' . $block->blockedUser->name . '?'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex h-8 items-center justify-center rounded-md border border-[#e2e5ee] bg-white px-3 text-xs font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                                            Unblock
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center">
                                    <p class="text-sm font-medium text-[#0e1a4a]">No blocked borrowers</p>
                                    <p class="mt-1 text-xs text-[#5b6478]">
                                        Students you block from requesting your items will appear here.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
