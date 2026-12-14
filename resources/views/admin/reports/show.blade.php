@php
    $targetName = $report->report_type === 'listing'
        ? ($targetListing?->item_name ?? 'Unavailable listing')
        : ($targetAccount?->name ?? 'Unavailable account');
    $reportTypeLabel = $report->report_type === 'listing' ? 'Listing' : 'User';
    $targetInitials = collect(preg_split('/\s+/', trim($targetAccount?->name ?? '')))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->join('');
    $evidenceSize = $report->evidence_size;
    $evidenceSizeLabel = $evidenceSize === null
        ? null
        : ($evidenceSize >= 1048576
            ? number_format($evidenceSize / 1048576, 1).' MB'
            : number_format($evidenceSize / 1024, 1).' KB');
@endphp

<x-layouts.app title="Report RP-{{ str_pad((string) $report->id, 4, '0', STR_PAD_LEFT) }} - Circlo">
    <div class="mx-auto max-w-[1200px]">
        <a href="{{ route('admin.reports.index') }}"
            class="inline-flex items-center gap-2 text-sm text-[#5b6478] hover:text-[#0e1a4a]">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 12H5m7 7-7-7 7-7" />
            </svg>
            Back to Reports
        </a>

        <header class="mt-4 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight sm:text-4xl">
                    {{ $reportTypeLabel }} report: {{ $targetName }}
                </h1>
                <p class="mt-2 text-sm text-[#5b6478]">
                    RP-{{ str_pad((string) $report->id, 4, '0', STR_PAD_LEFT) }}
                    · Submitted {{ $report->created_at->format('j M Y') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <span @class([
                    'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-medium',
                    'bg-[#ffefda] text-[#925800]' => $report->severity === 'Medium',
                    'bg-[#ffebea] text-[#bc3028]' => $report->severity === 'High',
                    'bg-[#eef0f4] text-[#626c80]' => $report->severity === 'Low',
                ])>
                    <span @class([
                        'size-1.5 rounded-full',
                        'bg-[#a86a00]' => $report->severity === 'Medium',
                        'bg-[#cf3f38]' => $report->severity === 'High',
                        'bg-[#748096]' => $report->severity === 'Low',
                    ])></span>
                    {{ $report->severity }}
                </span>
                <span @class([
                    'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-medium',
                    'bg-[#fff3df] text-[#945900]' => $report->status === 'Pending',
                    'bg-[#e7f5ef] text-[#16794e]' => $report->status === 'Resolved',
                ])>
                    <span @class([
                        'size-1.5 rounded-full',
                        'bg-[#a86a00]' => $report->status === 'Pending',
                        'bg-[#16815b]' => $report->status === 'Resolved',
                    ])></span>
                    {{ $report->status }}
                </span>
            </div>
        </header>

        <div class="mt-7 grid items-start gap-6 lg:grid-cols-[minmax(0,1.65fr)_minmax(320px,0.9fr)]">
            <section class="rounded-xl border border-[#e2e5ee] bg-white p-5 sm:p-6">
                <h2 class="text-lg font-semibold">What was reported</h2>

                <dl class="mt-5 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-[#697287]">Reason</dt>
                        <dd class="mt-1 font-medium">{{ $report->reason }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-[#697287]">Severity</dt>
                        <dd class="mt-1">{{ $report->severity }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-[#697287]">Date</dt>
                        <dd class="mt-1">{{ $report->created_at->format('j M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-[#697287]">Reporter</dt>
                        <dd class="mt-1">
                            {{ $report->reporter?->name ?? 'Unknown student' }}
                            @if ($report->reporter?->student_id)
                                ({{ $report->reporter->student_id }})
                            @endif
                        </dd>
                    </div>
                </dl>

                <div class="my-5 border-t border-[#e7eaf1]"></div>
                <h3 class="text-sm text-[#697287]">Description</h3>
                <p class="mt-1 whitespace-pre-line leading-7">{{ $report->description }}</p>

                <div class="mt-5">
                    <h3 class="text-sm text-[#697287]">Evidence</h3>
                    @if ($report->evidence_file !== null)
                        <a href="{{ route('admin.reports.evidence', $report) }}"
                            class="mt-2 inline-flex max-w-full items-center gap-2 rounded-md border border-[#e2e5ee] bg-[#f7f8fb] px-3 py-2 text-sm hover:bg-[#eef1f7]">
                            <svg class="size-4 shrink-0 text-[#697287]" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.82-2.83l8.48-8.48" />
                            </svg>
                            <span class="truncate">{{ $report->evidence_filename ?? 'Evidence file' }}</span>
                            @if ($evidenceSizeLabel)
                                <span class="shrink-0 text-xs text-[#697287]">{{ $evidenceSizeLabel }}</span>
                            @endif
                        </a>
                    @else
                        <p class="mt-1 text-sm text-[#697287]">No evidence attached.</p>
                    @endif
                </div>
            </section>

            <div class="grid gap-5">
                <section class="rounded-xl border border-[#e2e5ee] bg-white p-5">
                    <h2 class="text-sm font-medium text-[#5b6478]">Target</h2>

                    @if ($targetListing)
                        <div class="mt-4 flex items-center gap-3">
                            @if ($listingPhoto)
                                <img src="{{ route('photos.show', $listingPhoto) }}" alt="{{ $targetListing->item_name }}"
                                    class="size-14 shrink-0 rounded-lg bg-[#edf0f5] object-cover">
                            @else
                                <span class="grid size-14 shrink-0 place-items-center rounded-lg bg-[#edf0f5] text-[#697287]">
                                    <x-icon name="package" class="size-6" />
                                </span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $targetListing->item_name }}</p>
                                <span @class([
                                    'mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                    'bg-[#e7f5ef] text-[#16794e]' => $targetListing->listing_status === 'Published',
                                    'bg-[#eef0f4] text-[#626c80]' => $targetListing->listing_status !== 'Published',
                                ])>{{ $targetListing->listing_status }}</span>
                            </div>
                        </div>
                    @endif

                    @if ($targetAccount)
                        <div class="{{ $targetListing ? 'mt-4 border-t border-[#e7eaf1] pt-4' : 'mt-4' }} flex items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-[#dbe3ff] text-xs font-semibold text-[#2146d0]">
                                {{ $targetInitials ?: '?' }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">{{ $targetAccount->name }}</p>
                                <p class="mt-0.5 truncate text-sm text-[#697287]">
                                    {{ $targetListing ? 'Owner' : 'Student' }}
                                    @if ($targetAccount->student_id)
                                        · {{ $targetAccount->student_id }}
                                    @endif
                                </p>
                            </div>
                            <span @class([
                                'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
                                'bg-[#e7f5ef] text-[#16794e]' => $targetAccount->account_status === 'Active',
                                'bg-[#fff3df] text-[#945900]' => $targetAccount->account_status === 'Suspended',
                                'bg-[#eef0f4] text-[#626c80]' => $targetAccount->account_status === 'Removed',
                            ])>{{ $targetAccount->account_status }}</span>
                        </div>
                    @else
                        <p class="mt-3 text-sm text-[#697287]">The reported target is no longer available.</p>
                    @endif
                </section>

                <section class="rounded-xl border border-[#e2e5ee] bg-white p-5">
                    <h2 class="text-sm font-medium text-[#5b6478]">Decision</h2>

                    @if ($report->status === 'Pending')
                        <div class="mt-4 grid gap-2">
                            <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}">
                                @csrf
                                <button type="submit"
                                    class="min-h-10 w-full rounded-md border border-[#dfe3ed] bg-white px-4 py-2 text-sm font-medium hover:bg-[#f7f8fb]">
                                    Dismiss report
                                </button>
                            </form>

                            @if ($canRemoveListing)
                                <form method="POST" action="{{ route('admin.reports.remove-listing', $report) }}">
                                    @csrf
                                    <button type="submit"
                                        class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-md border border-[#f1c6c3] bg-white px-4 py-2 text-sm font-medium text-[#c33c35] hover:bg-[#fff5f4]">
                                        <x-icon name="trash" class="size-4" />
                                        <span>Remove listing</span>
                                    </button>
                                </form>
                            @endif

                            @if ($canSuspendUser)
                                <form method="POST" action="{{ route('admin.reports.suspend-user', $report) }}">
                                    @csrf
                                    <button type="submit"
                                        class="min-h-10 w-full rounded-md border border-[#f1c6c3] bg-white px-4 py-2 text-sm font-medium text-[#c33c35] hover:bg-[#fff5f4]">
                                        {{ $targetListing ? 'Suspend owner' : 'Suspend account' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                        <p class="mt-3 text-xs leading-5 text-[#697287]">
                            Each action is logged with your name and the time, and the report becomes Resolved.
                        </p>
                    @elseif ($adminAction)
                        <p class="mt-4 font-medium">{{ $adminAction->action_type }}</p>
                        @if ($adminAction->action_note)
                            <p class="mt-1 text-sm text-[#5b6478]">{{ $adminAction->action_note }}</p>
                        @endif
                        <p class="mt-3 text-xs leading-5 text-[#697287]">
                            Recorded by {{ $adminAction->admin_name }}
                            on {{ \Illuminate\Support\Carbon::parse($adminAction->action_date)->format('j M Y, g:i A') }}
                        </p>
                    @else
                        <p class="mt-3 text-sm text-[#697287]">
                            No decision log is available for this previously resolved report.
                        </p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-layouts.app>
