<x-layouts.app title="Reports - Circlo">
    <div class="mx-auto max-w-[1400px]">
        <header class="mb-7">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Reports</h1>
            <p class="mt-2 text-sm text-[#5b6478] sm:text-base">
                Listing and user reports from students. High severity first when you have little time.
            </p>
        </header>

        <nav class="mb-6 flex gap-1 border-b border-[#dfe3ed]" aria-label="Report status">
            @foreach ([
                ['label' => 'Pending', 'status' => 'pending', 'count' => $counts['pending']],
                ['label' => 'Resolved', 'status' => 'resolved', 'count' => $counts['resolved']],
                ['label' => 'All', 'status' => 'all', 'count' => $counts['all']],
            ] as $tab)
                @php
                    $isActive = $status === $tab['status'];
                    $tabUrl = $tab['status'] === 'all'
                        ? route('admin.reports.index')
                        : route('admin.reports.index', ['status' => $tab['status']]);
                @endphp
                <a href="{{ $tabUrl }}" @if ($isActive) aria-current="page" @endif
                    class="inline-flex items-center gap-2 border-b-2 px-3 py-3 text-sm font-medium {{ $isActive ? 'border-[#2146d0] text-[#0e1a4a]' : 'border-transparent text-[#5b6478] hover:border-[#c5cce0] hover:text-[#0e1a4a]' }}">
                    {{ $tab['label'] }}
                    <span @class([
                        'grid min-w-6 place-items-center rounded-full px-1.5 py-0.5 text-xs',
                        'bg-[#2146d0] text-white' => $isActive,
                        'bg-[#edf0f5] text-[#5b6478]' => ! $isActive,
                    ])>{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.65fr)_minmax(310px,0.95fr)]">
            <section class="overflow-hidden rounded-xl border border-[#e2e5ee] bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[660px] text-left text-sm">
                        <thead class="bg-[#fafbfc] text-[#5b6478]">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-medium sm:px-5">Target</th>
                                <th scope="col" class="px-4 py-3 font-medium">Type</th>
                                <th scope="col" class="px-4 py-3 font-medium">Severity</th>
                                <th scope="col" class="px-4 py-3 font-medium">Date</th>
                                <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7eaf1]">
                            @forelse ($reports as $report)
                                @php
                                    $target = $report->report_type === 'user'
                                        ? $report->targetAccount?->name
                                        : $report->targetListing?->item_name;
                                    $isSelected = $selectedReport?->is($report) ?? false;
                                    $reportUrl = route('admin.reports.index', [
                                        ...($status === 'all' ? [] : ['status' => $status]),
                                        'report_id' => $report->id,
                                    ]);
                                @endphp
                                <tr @class(['bg-[#f1f4ff]' => $isSelected])>
                                    <td class="px-4 py-3 sm:px-5">
                                        <a href="{{ $reportUrl }}"
                                            @if ($isSelected) aria-current="true" @endif
                                            class="block rounded-sm font-medium text-[#0e1a4a] hover:text-[#2146d0]">
                                            <span class="block">{{ $target ?? 'Target unavailable' }}</span>
                                            <span class="mt-0.5 block text-xs font-normal text-[#697287]">
                                                RP-{{ str_pad((string) $report->id, 4, '0', STR_PAD_LEFT) }}
                                            </span>
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-[#0e1a4a]">
                                        {{ $report->report_type === 'user' ? 'User' : 'Listing' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-[#ffebea] text-[#c33c35]' => $report->severity === 'High',
                                            'bg-[#fff3df] text-[#945900]' => $report->severity === 'Medium',
                                            'bg-[#eef0f4] text-[#626c80]' => $report->severity === 'Low',
                                        ])>
                                            <span @class([
                                                'size-1.5 rounded-full',
                                                'bg-[#cf3f38]' => $report->severity === 'High',
                                                'bg-[#a86a00]' => $report->severity === 'Medium',
                                                'bg-[#748096]' => $report->severity === 'Low',
                                            ])></span>
                                            {{ $report->severity }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-[#0e1a4a]">
                                        {{ $report->created_at->format('j M Y') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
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
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center">
                                        <p class="font-medium text-[#0e1a4a]">No {{ $status === 'all' ? 'reports' : $status.' reports' }}</p>
                                        <p class="mt-1 text-sm text-[#697287]">Reports will appear here when students submit them.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($reports->hasPages())
                    <div class="border-t border-[#e7eaf1] px-4 py-3 sm:px-5">
                        {{ $reports->links() }}
                    </div>
                @endif
            </section>

            <aside id="selected-report" class="rounded-xl border border-[#e2e5ee] bg-white p-5 sm:p-6">
                @if ($selectedReport)
                    @php
                        $selectedTarget = $selectedReport->report_type === 'user'
                            ? $selectedReport->targetAccount?->name
                            : $selectedReport->targetListing?->item_name;
                        $openReportUrl = route('admin.reports.show', $selectedReport);
                    @endphp
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-xs text-[#697287]">
                            RP-{{ str_pad((string) $selectedReport->id, 4, '0', STR_PAD_LEFT) }}
                            · {{ $selectedReport->report_type === 'user' ? 'User' : 'Listing' }} report
                        </p>
                        <span @class([
                            'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                            'bg-[#ffebea] text-[#c33c35]' => $selectedReport->severity === 'High',
                            'bg-[#fff3df] text-[#945900]' => $selectedReport->severity === 'Medium',
                            'bg-[#eef0f4] text-[#626c80]' => $selectedReport->severity === 'Low',
                        ])>
                            <span @class([
                                'size-1.5 rounded-full',
                                'bg-[#cf3f38]' => $selectedReport->severity === 'High',
                                'bg-[#a86a00]' => $selectedReport->severity === 'Medium',
                                'bg-[#748096]' => $selectedReport->severity === 'Low',
                            ])></span>
                            {{ $selectedReport->severity }}
                        </span>
                    </div>

                    <h2 class="mt-2 text-xl font-semibold text-[#0e1a4a]">
                        {{ $selectedTarget ?? 'Target unavailable' }}
                    </h2>
                    <p class="mt-4 font-medium text-[#0e1a4a]">{{ $selectedReport->reason }}</p>
                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-[#5b6478]">
                        {{ $selectedReport->description }}
                    </p>
                    <p class="mt-4 text-xs leading-5 text-[#697287]">
                        Reported by {{ $selectedReport->reporter?->name ?? 'Unknown student' }}
                        on {{ $selectedReport->created_at->format('j M Y') }}
                    </p>

                    <a href="{{ $openReportUrl }}"
                        class="mt-5 flex min-h-10 items-center justify-center rounded-md bg-[#2146d0] px-4 py-2 text-sm font-medium text-white hover:bg-[#193bb4]">
                        {{ $selectedReport->status === 'Resolved' ? 'View resolution' : 'Open report' }}
                    </a>
                @else
                    <div class="py-8 text-center">
                        <h2 class="font-semibold text-[#0e1a4a]">No report selected</h2>
                        <p class="mt-1 text-sm text-[#697287]">Select a report to see its details.</p>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.app>
