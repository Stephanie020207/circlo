<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Circlo - Borrow. Share. Make it count.</title>
    <meta name="description"
        content="Borrow, lend and rent books, gadgets, sports gear and more from fellow ITS students.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter-tight:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            /* Figma palette */
            --navy: #0e1a4a;
            /* 0E1A4A  ink navy: dark bands, headings */
            --navy-2: #18265e;
            /* 18265E  raised navy: hover on dark */
            --ink: #0e1a4a;
            --muted: #5b6478;
            /* 5B6478  slate: secondary text */
            --paper: #f4f5f8;
            /* mist: light band */
            --line: #e2e5ee;
            /* E2E5EE  borders on light */
            --accent: #2146d0;
            /* 2146D0  Circlo blue */
            --on-navy: #aeb5cf;
            /* AEB5CF  body text on navy */
            --on-navy-soft: #c9cfe4;
            /* C9CFE4  nav links, hero text on navy */
            --tag: #afc0ff;
            /* AFC0FF  small labels on navy */
            --chip: #d3d8ea;
            /* D3D8EA  placeholders, hover on white */
        }

        body {
            font-family: 'Inter Tight', ui-sans-serif, system-ui, sans-serif;
            color: var(--ink);
            background: #fff;
            -webkit-font-smoothing: antialiased;
        }

        h1,
        h2,
        h3 {
            letter-spacing: -0.02em;
        }
    </style>
</head>

@php
    // Looks for public/images/landing/{name}.{jpg,jpeg,png,webp}; returns null when the photo is not there yet
    $photo = function (string $name) {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists(public_path("images/landing/{$name}.{$ext}"))) {
                return asset("images/landing/{$name}.{$ext}");
            }
        }
        return null;
    };

    // Optional logo: put public/images/logo.svg (or logo.png). Without it the wordmark below is used.
    $logo = null;
    foreach (['svg', 'png'] as $ext) {
        if (file_exists(public_path("images/logo.{$ext}"))) {
            $logo = asset("images/logo.{$ext}");
            break;
        }
    }

    $categories = [
        ['books', 'Books', 'Calculus, physics, course readers'],
        ['electronics', 'Electronics', 'Laptops, cameras, calculators'],
        ['fashion', 'Fashion', 'Blazers for presentations, hoodies'],
        ['sports', 'Sports', 'Bikes, tents, badminton rackets'],
        ['tools', 'Tools', 'Drills and hand tools for projects'],
    ];

    $steps = [
        [
            '01',
            'Find it',
            'Search by name or browse by category. Each listing shows the price per day, the pickup point on campus and how the owner has been rated.',
        ],
        [
            '02',
            'Request your dates',
            'Pick a start and end date and see the total before you send. The owner accepts or declines, and you see the answer in My transactions.',
        ],
        [
            '03',
            'Pick up and return',
            'Meet at the pickup point. When you are done, hand it back and press Return item. The loan closes once the owner confirms it.',
        ],
    ];

    $ways = [
        [
            'Sharing',
            'Always free',
            'Pass on something you are not using, like a hoodie for a field trip, and get it back afterwards.',
        ],
        [
            'Lending',
            'Free or a small daily fee',
            'You set the maximum number of days. Good for textbooks, tents and tools.',
        ],
        ['Renting', 'A daily price', 'You set a minimum number of days. Suits cameras, laptops and formal wear.'],
    ];

    $safety = [
        [
            'The owner confirms every return',
            'A loan only closes when the owner confirms the item came back in the agreed condition. Late returns are recorded.',
        ],
        [
            'Ratings go both ways',
            'Borrowers rate the item and the owner. Owners rate borrowers on communication, punctuality and the condition of what came back.',
        ],
        [
            'Anyone can report a listing or a person',
            'Campus admins review each report and can remove a listing or suspend an account.',
        ],
    ];
@endphp

<body>
    {{-- ============ Hero ============ --}}
    <section class="flex min-h-screen flex-col bg-[var(--navy)] text-white">
        <div class="mx-auto flex w-full max-w-7xl flex-1 flex-col px-6 lg:px-10">
            <header class="flex items-center justify-between py-6">
                <a href="{{ url('/') }}" aria-label="Circlo home">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="Circlo" class="h-8 w-auto">
                    @else
                        <span class="text-lg font-bold tracking-[0.18em]">CIRCLO</span>
                    @endif
                </a>
                <nav class="flex items-center gap-1 text-sm sm:gap-3">
                    <a href="#how-it-works"
                        class="hidden px-3 py-2 text-[var(--on-navy-soft)] hover:text-white sm:inline">How it works</a>
                    <a href="{{ route('login') }}" class="px-3 py-2 text-[var(--on-navy-soft)] hover:text-white">Log
                        in</a>
                    <a href="{{ route('register') }}"
                        class="rounded-md bg-white px-4 py-2 font-medium text-[var(--navy)] hover:bg-[var(--chip)]">Create
                        account</a>
                </nav>
            </header>

            <div
                class="grid flex-1 content-center items-center gap-12 pb-16 pt-6 lg:grid-cols-2 lg:gap-16 lg:pb-24 lg:pt-10">
                <div>
                    <h1 class="text-6xl font-semibold leading-[0.95] sm:text-7xl xl:text-[5.5rem]">
                        Borrow.<br>Share.<br>Make it<br>count.
                    </h1>
                    <p class="mt-8 max-w-md text-base leading-relaxed text-[var(--on-navy-soft)]">
                        Borrow books, gadgets, sports gear and more from fellow ITS students, for a day or a few weeks,
                        without buying something you only need briefly.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('register') }}"
                            class="rounded-md bg-white px-5 py-3 text-sm font-medium text-[var(--navy)] hover:bg-[var(--chip)]">Create
                            account</a>
                        <a href="{{ route('login') }}"
                            class="rounded-md border border-white/15 px-5 py-3 text-sm font-medium text-white hover:bg-[var(--navy-2)]">Log
                            in</a>
                    </div>
                </div>

                <div class="grid h-[420px] grid-cols-[2.1fr_1fr] gap-3 sm:h-[480px]">
                    <div class="flex min-h-0 flex-col gap-3">
                        <x-landing.tile class="flex-[2.1]" :src="$photo('tent')" label="Camping tent, 4 person"
                            price="Rp 15.000 / day" />
                        <x-landing.tile class="flex-1" :src="$photo('hoodie')" label="Jacket hoodie" price="Free" />
                    </div>
                    <div class="flex min-h-0 flex-col gap-3">
                        <x-landing.tile class="flex-1" :src="$photo('textbook')" label="Calculus textbook" price="Free" />
                        <x-landing.tile class="flex-1" :src="$photo('camera')" label="Canon EOS R50"
                            price="Rp 75.000 / day" />
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ How it works ============ --}}
    <section id="how-it-works" class="scroll-mt-4 py-20 lg:py-28">
        <div class="mx-auto grid max-w-7xl gap-10 px-6 lg:grid-cols-[1fr_2fr] lg:gap-16 lg:px-10">
            <div>
                <h2 class="text-4xl font-semibold sm:text-5xl">How it works</h2>
                <p class="mt-4 max-w-xs text-base leading-relaxed text-[var(--muted)]">Three steps from finding
                    something to giving it back.</p>
            </div>

            <ol class="border-t border-[var(--line)]">
                @foreach ($steps as [$number, $name, $text])
                    <li class="grid gap-3 border-b border-[var(--line)] py-8 md:grid-cols-[4rem_15rem_1fr] md:gap-6">
                        <span class="pt-1 text-xs font-medium text-[var(--accent)]">{{ $number }}</span>
                        <h3 class="text-xl font-semibold">{{ $name }}</h3>
                        <p class="text-[15px] leading-relaxed text-[var(--muted)]">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ============ What people share ============ --}}
    <section class="bg-[var(--paper)] py-20 lg:py-24">
        <div class="mx-auto max-w-7xl px-6 lg:px-10">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <h2 class="text-4xl font-semibold sm:text-5xl">What people share</h2>
                <p class="max-w-xs text-base leading-relaxed text-[var(--muted)]">
                    Five categories, from the books on your reading list to the tools for your final project.
                </p>
            </div>

            <div class="mt-12 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
                @foreach ($categories as [$key, $name, $text])
                    <div class="overflow-hidden rounded-lg border border-[var(--line)] bg-white">
                        <div class="aspect-[4/3] bg-[var(--chip)]">
                            @if ($src = $photo($key))
                                <img src="{{ $src }}" alt="{{ $name }}"
                                    class="size-full object-cover">
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="text-[15px] font-semibold">{{ $name }}</h3>
                            <p class="mt-1 text-[13px] leading-snug text-[var(--muted)]">{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ Three ways to offer ============ --}}
    <section class="bg-[var(--navy)] py-20 text-white lg:py-28">
        <div class="mx-auto max-w-7xl px-6 lg:px-10">
            <h2 class="max-w-md text-4xl font-semibold sm:text-5xl">Three ways to offer what you own</h2>

            <div class="mt-14 border-t border-white/15">
                @foreach ($ways as [$name, $tag, $text])
                    <div
                        class="grid gap-3 border-b border-white/15 py-8 lg:grid-cols-[1.5fr_1fr_2fr] lg:items-center lg:gap-8">
                        <h3 class="text-5xl font-semibold sm:text-6xl">{{ $name }}</h3>
                        <p class="text-sm text-[var(--tag)]">{{ $tag }}</p>
                        <p class="text-[15px] leading-relaxed text-[var(--on-navy)]">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ Why it is safe ============ --}}
    <section class="py-20 lg:py-28">
        <div class="mx-auto grid max-w-7xl gap-10 px-6 lg:grid-cols-[1fr_2fr] lg:gap-16 lg:px-10">
            <h2 class="text-4xl font-semibold sm:text-5xl">Why it is safe</h2>

            <div class="grid gap-8 md:grid-cols-3">
                @foreach ($safety as [$name, $text])
                    <div class="border-t-2 border-[var(--navy)] pt-4">
                        <h3 class="text-base font-semibold leading-snug">{{ $name }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-[var(--muted)]">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ Final call to action + footer ============ --}}
    <section class="bg-[var(--navy)] text-white">
        <div
            class="mx-auto flex max-w-7xl flex-col gap-10 px-6 py-20 lg:flex-row lg:items-end lg:justify-between lg:px-10 lg:py-28">
            <h2 class="max-w-2xl text-4xl font-semibold leading-tight sm:text-5xl">
                The thing you need for a week is probably on a shelf across campus.
            </h2>
            <div class="flex shrink-0 gap-3">
                <a href="{{ route('register') }}"
                    class="inline-flex items-center gap-2 rounded-md bg-white px-5 py-3 text-sm font-medium text-[var(--navy)] hover:bg-[var(--chip)]">
                    Create account
                    <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"
                        aria-hidden="true">
                        <path d="M3 8h10M9 4l4 4-4 4" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
                <a href="{{ route('login') }}"
                    class="rounded-md border border-white/15 px-5 py-3 text-sm font-medium text-white hover:bg-[var(--navy-2)]">Log
                    in</a>
            </div>
        </div>

        <div class="border-t border-white/15">
            <div
                class="mx-auto flex max-w-7xl flex-col gap-4 px-6 py-6 text-xs text-[var(--on-navy)] sm:flex-row sm:items-center sm:justify-between lg:px-10">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-5">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="Circlo" class="h-6 w-auto">
                    @else
                        <span class="text-sm font-bold tracking-[0.18em] text-white">CIRCLO</span>
                    @endif
                    <p>For students of ITS Surabaya. Items are shared, lent or rented, never sold.</p>
                </div>
                <p>&copy; {{ date('Y') }} Circlo</p>
            </div>
        </div>
    </section>
</body>

</html>
