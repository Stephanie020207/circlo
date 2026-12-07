<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Circlo' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-100 text-slate-900">
    <div class="flex min-h-screen">
        <aside class="w-60 bg-slate-900 text-white flex flex-col p-4">
            <div class="text-2xl font-bold mb-8">CIRCLO</div>
            @php
                $isAdmin = \App\Support\Roles::isAdmin(auth()->user());
                $links = $isAdmin
                    ? [
                        'Dashboard' => '/admin',
                        'Accounts' => '/admin/accounts',
                        'Listings' => '/admin/listings',
                        'Categories' => '/admin/categories',
                        'Transactions' => '/admin/transactions',
                    ]
                    : [
                        'Home' => '/home',
                        'Explore' => '/explore',
                        'My Transactions' => '/my-transactions',
                        'Incoming Requests' => '/requests',
                        'My Items' => '/my-items',
                    ];

                // red badge on "Incoming Requests": pending requests on the user's own items
                $badges = [];
                if (!$isAdmin) {
                    $badges['/requests'] = \App\Models\SharingRequest::where('status', 'Pending')
                        ->whereHas('itemListing', fn($l) => $l->where('owner_id', auth()->id()))
                        ->count();
                }
            @endphp
            <nav class="flex flex-col gap-1">
                @foreach ($links as $label => $path)
                    @php
                        $active = $path === '/admin' ? request()->is('admin') : request()->is(ltrim($path, '/') . '*');
                        $badge = $badges[$path] ?? 0;
                    @endphp
                    <a href="{{ url($path) }}"
                        class="flex items-center justify-between px-3 py-2 rounded-lg {{ $active ? 'bg-blue-600' : 'hover:bg-slate-800' }}">
                        <span>{{ $label }}</span>
                        @if ($badge > 0)
                            <span
                                class="min-w-5 rounded-full bg-red-500 px-1.5 text-center text-xs font-semibold leading-5 text-white"
                                title="{{ $badge }} pending {{ Str::plural('request', $badge) }}">{{ $badge > 99 ? '99+' : $badge }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
            <div class="mt-auto text-sm text-slate-300">
                <a href="{{ route('profile.show') }}" class="hover:text-white">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="text-slate-400 hover:text-white">Log out</button>
                </form>
            </div>
        </aside>
        <main class="flex-1 p-8">
            <x-alert />
            {{ $slot }}
        </main>
    </div>
</body>

</html>
