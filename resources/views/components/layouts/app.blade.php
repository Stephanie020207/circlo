@props(['title' => 'Circlo'])
@php
    $user = auth()->user();
    $isAdmin = \App\Support\Roles::isAdmin($user);
    $initials = collect(preg_split('/\s+/', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->join('');

    // pending requests on the user's own items (badge on "Incoming requests")
    $pending = 0;
    if (!$isAdmin) {
        $pending = \App\Models\SharingRequest::where('status', 'Pending')
            ->whereHas('itemListing', fn($l) => $l->where('owner_id', $user->id))
            ->count();
    }

    // [label, route, icon, active route patterns, badge]
    $nav = $isAdmin
        ? [
            ['Dashboard', route('admin.dashboard'), 'dashboard', ['admin.dashboard'], 0],
            ['Reports', route('admin.reports.index'), 'flag', ['admin.reports.*'], $pendingReports],
            ['Accounts', route('admin.accounts.index'), 'users', ['admin.accounts.*'], 0],
            ['Listings', route('admin.listings.index'), 'package', ['admin.listings.*'], 0],
            ['Categories', route('admin.categories.index'), 'list', ['admin.categories.*'], 0],
            ['Transactions', route('admin.transactions.index'), 'arrows', ['admin.transactions.*'], 0],
        ]
        : [
            ['Home', route('home'), 'home', ['home'], 0],
            ['Explore', route('explore.index'), 'compass', ['explore.*', 'requests.create', 'requests.store'], 0],
            ['My items', route('listings.index'), 'package', ['listings.*'], 0],
            ['Incoming requests', route('requests.index'), 'inbox', ['requests.index', 'requests.show'], $pending],
            ['My transactions', route('transactions.index'), 'arrows', ['transactions.*', 'returns.*', 'reviews.*'], 0],
            ['Blocked borrowers', route('blacklist.index'), 'ban', ['blacklist.*'], 0],
        ];
    $mobileLabels = ['Home', 'Explore', 'Items', 'Requests', 'Transactions'];
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/circlo.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=schibsted-grotesk:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Schibsted Grotesk', ui-sans-serif, system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
            font-variant-numeric: tabular-nums;
        }

        h1,
        h2,
        h3 {
            letter-spacing: -0.015em;
        }

        summary::-webkit-details-marker {
            display: none;
        }
    </style>
</head>

<body class="bg-[#f4f5f8] text-[#0e1a4a]">
    <div class="flex min-h-screen">

        {{-- ============ Sidebar (desktop) ============ --}}
        <aside
            class="sticky top-0 hidden h-screen w-[248px] shrink-0 flex-col bg-[#0e1a4a] px-4 py-5 text-white lg:flex">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ $isAdmin ? route('admin.dashboard') : route('home') }}" aria-label="Circlo home"
                    class="w-fit"><x-logo variant="on-navy" /></a>
                @if ($isAdmin)
                    <span
                        class="rounded-full bg-white px-2 py-1 text-[10px] font-semibold text-[#0e1a4a]">Admin</span>
                @endif
            </div>

            <nav class="mt-8 flex flex-col gap-1" aria-label="Main">
                @foreach ($nav as [$label, $href, $icon, $patterns, $badge])
                    @php $active = request()->routeIs(...$patterns); @endphp
                    <a href="{{ $href }}" @if ($active) aria-current="page" @endif
                        class="flex items-center gap-3 rounded-md px-3 py-2.5 text-[15px] leading-tight {{ $active ? 'bg-[#2146d0] font-medium text-white' : 'text-white/75 hover:bg-white/5 hover:text-white' }}">
                        <x-icon :name="$icon" />
                        <span class="flex-1">{{ $label }}</span>
                        @if ($badge > 0)
                            <span
                                class="grid min-w-5 place-items-center rounded-full bg-white px-1.5 text-xs font-semibold leading-5 text-[#0e1a4a]"
                                title="{{ $badge }} pending {{ \Illuminate\Support\Str::plural($label === 'Reports' ? 'report' : 'request', $badge) }}">{{ $badge > 99 ? '99+' : $badge }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto border-t border-white/15 pt-4">
                @if ($isAdmin)
                    <div class="flex items-center gap-3 px-2 py-2">
                        <span
                            class="grid size-10 place-items-center rounded-full bg-[#d3d8ea] text-sm font-semibold text-[#0e1a4a]">{{ $initials }}</span>
                        <span class="min-w-0 text-sm leading-tight"><span
                                class="block truncate font-medium">{{ $user->name }}</span><span
                                class="text-[#aeb5cf]">Administrator</span></span>
                    </div>
                @else
                    <a href="{{ route('profile.show') }}"
                        class="flex items-center gap-3 rounded-md px-2 py-2 hover:bg-white/5">
                        <span
                            class="grid size-10 place-items-center rounded-full bg-[#d3d8ea] text-sm font-semibold text-[#0e1a4a]">{{ $initials }}</span>
                        <span class="min-w-0 text-sm leading-tight"><span
                                class="block truncate font-medium">{{ $user->name }}</span><span
                                class="text-[#aeb5cf]">View profile</span></span>
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                    @csrf
                    <button type="submit"
                        class="flex w-full items-center gap-3 rounded-md px-3 py-2.5 text-[15px] text-white/75 hover:bg-white/5 hover:text-white">
                        <x-icon name="log-out" /> Log out
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">

            {{-- ============ Top bar (mobile) ============ --}}
            <header class="sticky top-0 z-30 border-b border-[#e2e5ee] bg-white lg:hidden">
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <div class="flex items-center gap-2">
                        <a href="{{ $isAdmin ? route('admin.dashboard') : route('home') }}"
                            aria-label="Circlo home"><x-logo /></a>
                        @if ($isAdmin)
                            <span
                                class="rounded-full bg-[#0e1a4a] px-2 py-1 text-[10px] font-semibold text-white">Admin</span>
                        @endif
                    </div>

                    <details class="relative">
                        <summary
                            class="grid size-9 cursor-pointer list-none place-items-center rounded-full bg-[#d3d8ea] text-sm font-semibold text-[#0e1a4a]"
                            aria-label="Menu">
                            @if ($isAdmin)
                                <x-icon name="menu" />
                            @else
                                {{ $initials }}
                            @endif
                        </summary>
                        <div
                            class="absolute right-0 mt-2 w-60 rounded-[10px] border border-[#e2e5ee] bg-white py-1 text-sm shadow-lg">
                            <p class="truncate px-4 py-2 font-medium">{{ $user->name }}</p>
                            @if ($isAdmin)
                                @foreach ($nav as [$label, $href])
                                    <a href="{{ $href }}"
                                        class="block px-4 py-2.5 hover:bg-[#f4f5f8]">{{ $label }}</a>
                                @endforeach
                            @else
                                <a href="{{ route('profile.show') }}"
                                    class="block px-4 py-2.5 hover:bg-[#f4f5f8]">Profile</a>
                                <a href="{{ route('blacklist.index') }}"
                                    class="block px-4 py-2.5 hover:bg-[#f4f5f8]">Blocked borrowers</a>
                                <a href="{{ route('listings.create') }}"
                                    class="block px-4 py-2.5 hover:bg-[#f4f5f8]">Add item</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-[#e2e5ee]">
                                @csrf
                                <button type="submit"
                                    class="block w-full px-4 py-2.5 text-left hover:bg-[#f4f5f8]">Log
                                    out</button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 pb-24 sm:px-6 lg:px-10 lg:py-8 lg:pb-10">
                <x-alert />
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- ============ Bottom navigation (mobile, students) ============ --}}
    @unless ($isAdmin)
        <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-[#e2e5ee] bg-white lg:hidden"
            aria-label="Main">
            @foreach (array_slice($nav, 0, 5) as $i => [$label, $href, $icon, $patterns, $badge])
                @php $active = request()->routeIs(...$patterns); @endphp
                <a href="{{ $href }}" @if ($active) aria-current="page" @endif
                    class="relative flex flex-col items-center gap-1 py-2.5 text-[11px] {{ $active ? 'font-medium text-[#2146d0]' : 'text-[#5b6478]' }}">
                    <span class="relative">
                        <x-icon :name="$icon" class="size-5" />
                        @if ($badge > 0)
                            <span
                                class="absolute -right-2.5 -top-1.5 grid min-w-4 place-items-center rounded-full bg-[#2146d0] px-1 text-[10px] font-semibold leading-4 text-white">{{ $badge > 99 ? '99+' : $badge }}</span>
                        @endif
                    </span>
                    {{ $mobileLabels[$i] }}
                </a>
            @endforeach
        </nav>
    @endunless
</body>

</html>
