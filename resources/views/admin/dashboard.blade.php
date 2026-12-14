<x-layouts.app title="Admin Dashboard - Circlo">
    <div class="mx-auto max-w-7xl">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Dashboard</h1>
                <p class="mt-1 text-sm text-[#5b6478]">Platform status on {{ $platformDate }}</p>
            </div>
            <a href="{{ route('admin.reports.index') }}"
                class="inline-flex items-center gap-2 rounded-md border border-[#d9deeb] bg-white px-4 py-2 text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                <x-icon name="flag" class="size-4" />
                All reports
            </a>
        </div>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Platform statistics">
            <a href="{{ route('admin.accounts.index') }}"
                class="rounded-xl border border-[#e2e5ee] bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-[#5b6478]">Total users</p>
                    <span class="grid size-9 place-items-center rounded-lg bg-[#edf1ff] text-[#2146d0]"><x-icon
                            name="users" /></span>
                </div>
                <p class="mt-3 text-3xl font-bold">{{ number_format($stats['total_users']) }}</p>
                <p class="mt-1 text-xs text-[#5b6478]">{{ number_format($stats['active_users']) }} active</p>
            </a>

            <a href="{{ route('admin.listings.index') }}"
                class="rounded-xl border border-[#e2e5ee] bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-[#5b6478]">Total items</p>
                    <span class="grid size-9 place-items-center rounded-lg bg-[#e8f7f1] text-[#16815b]"><x-icon
                            name="package" /></span>
                </div>
                <p class="mt-3 text-3xl font-bold">{{ number_format($stats['total_items']) }}</p>
                <p class="mt-1 text-xs text-[#5b6478]">{{ number_format($stats['removed_items']) }} removed</p>
            </a>

            <a href="{{ route('admin.transactions.index', ['status' => 'Active']) }}"
                class="rounded-xl border border-[#e2e5ee] bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-[#5b6478]">Active transactions</p>
                    <span class="grid size-9 place-items-center rounded-lg bg-[#fff4e5] text-[#bd6c00]"><x-icon
                            name="arrows" /></span>
                </div>
                <p class="mt-3 text-3xl font-bold">{{ number_format($stats['active_transactions']) }}</p>
                <p class="mt-1 text-xs text-[#5b6478]">{{ number_format($stats['overdue_transactions']) }} overdue</p>
            </a>

            <a href="{{ route('admin.reports.index', ['status' => 'pending']) }}"
                class="rounded-xl border border-[#e2e5ee] bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-[#5b6478]">Pending reports</p>
                    <span class="grid size-9 place-items-center rounded-lg bg-[#fff0f0] text-[#c33c45]"><x-icon
                            name="flag" /></span>
                </div>
                <p class="mt-3 text-3xl font-bold">{{ number_format($stats['pending_reports']) }}</p>
                <p class="mt-1 text-xs text-[#5b6478]">{{ number_format($stats['high_severity_reports']) }} high
                    severity</p>
            </a>
        </section>

        <section id="recent-reports" class="mt-8 overflow-hidden rounded-xl border border-[#e2e5ee] bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e2e5ee] px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-lg font-semibold">Recent reports</h2>
                    <p class="mt-0.5 text-sm text-[#5b6478]">Reports awaiting admin review</p>
                </div>
                <a href="{{ route('admin.reports.index') }}" class="text-sm font-medium text-[#2146d0] hover:underline">All reports
                    <span aria-hidden="true">&rarr;</span></a>
            </div>

            @if ($recentReports->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-[#f8f9fc] text-xs font-semibold uppercase tracking-wide text-[#697287]">
                            <tr>
                                <th scope="col" class="px-6 py-3">Report</th>
                                <th scope="col" class="px-6 py-3">Target</th>
                                <th scope="col" class="px-6 py-3">Reason</th>
                                <th scope="col" class="px-6 py-3">Severity</th>
                                <th scope="col" class="px-6 py-3">Submitted</th>
                                <th scope="col" class="px-6 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf0f5]">
                            @foreach ($recentReports as $report)
                                @php
                                    $target = $report->report_type === 'user'
                                        ? $report->targetAccount?->name
                                        : $report->targetListing?->item_name;
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 font-medium text-[#0e1a4a]">
                                        {{ $report->report_type === 'user' ? 'User report' : 'Listing report' }}
                                    </td>
                                    <td class="max-w-56 truncate px-6 py-4 text-[#38445c]">{{ $target ?? 'Target unavailable' }}</td>
                                    <td class="max-w-64 truncate px-6 py-4 text-[#38445c]">{{ $report->reason }}</td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <span @class([
                                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                                            'bg-[#fff0f0] text-[#b4232c]' => $report->severity === 'High',
                                            'bg-[#fff4e5] text-[#9a5a00]' => $report->severity === 'Medium',
                                            'bg-[#edf1ff] text-[#3453b4]' => $report->severity === 'Low',
                                        ])>{{ $report->severity }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-[#5b6478]">
                                        {{ $report->created_at?->format('j M Y') }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('admin.reports.show', $report) }}"
                                            class="inline-flex rounded-md border border-[#d9deeb] px-3 py-1.5 text-xs font-medium text-[#2146d0] hover:bg-[#f4f6ff]">
                                            Open report
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <span class="mx-auto grid size-11 place-items-center rounded-full bg-[#f4f5f8] text-[#697287]">
                        <x-icon name="flag" class="size-5" />
                    </span>
                    <h3 class="mt-3 font-semibold">No pending reports</h3>
                    <p class="mt-1 text-sm text-[#5b6478]">New reports will appear here for review.</p>
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
