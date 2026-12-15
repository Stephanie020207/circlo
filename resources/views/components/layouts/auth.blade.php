@props(['title' => 'Circlo', 'heading', 'subheading', 'tab' => 'login'])
@php
    // Photos for the left panel: public/images/auth/{bicycle,books,tripod}.{jpg,jpeg,png,webp}
    $photo = function (string $name) {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists(public_path("images/auth/{$name}.{$ext}"))) {
                return asset("images/auth/{$name}.{$ext}");
            }
        }
        return null;
    };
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
        h2 {
            letter-spacing: -0.02em;
        }
    </style>
</head>

<body class="bg-white text-[#0e1a4a]">
    <div class="grid min-h-screen lg:grid-cols-[47fr_53fr]">

        {{-- Mobile top bar --}}
        <div class="bg-[#0e1a4a] px-6 py-5 lg:hidden">
            <a href="{{ url('/') }}" aria-label="Circlo home"><x-logo variant="on-navy" /></a>
        </div>

        {{-- Left panel (desktop) --}}
        <aside class="hidden flex-col bg-[#0e1a4a] p-12 text-white lg:flex">
            <a href="{{ url('/') }}" aria-label="Circlo home" class="w-fit"><x-logo variant="on-navy" /></a>

            <div class="flex flex-1 flex-col justify-center">
                <h2 class="max-w-md text-[2.6rem] font-semibold leading-[1.1]">Borrow what you need. Lend what you are
                    not using.</h2>

                <div class="mt-10 grid max-w-[30rem] grid-cols-3 gap-3">
                    @foreach (['bicycle', 'books', 'tripod'] as $name)
                        <div class="aspect-[3/4] overflow-hidden rounded-lg bg-[#18265e]">
                            @if ($src = $photo($name))
                                <img src="{{ $src }}" alt="" class="size-full object-cover">
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <p class="text-sm text-[#aeb5cf]">For students of ITS Surabaya.</p>
        </aside>

        {{-- Form side --}}
        <main class="flex items-start justify-center px-6 py-10 sm:items-center sm:py-12 lg:px-16">
            <div class="w-full max-w-[420px]">
                <h1 class="text-3xl font-semibold">{{ $heading }}</h1>
                <p class="mt-2 text-[15px] text-[#5b6478]">{{ $subheading }}</p>

                <nav class="mt-8 grid grid-cols-2 gap-1 rounded-lg border border-[#e2e5ee] bg-[#f4f5f8] p-1"
                    aria-label="Log in or create an account">
                    <a href="{{ route('login') }}" @if ($tab === 'login') aria-current="page" @endif
                        class="rounded-md border py-2 text-center text-sm {{ $tab === 'login' ? 'border-[#e2e5ee] bg-white font-medium text-[#0e1a4a]' : 'border-transparent text-[#5b6478] hover:text-[#0e1a4a]' }}">Log
                        in</a>
                    <a href="{{ route('register') }}" @if ($tab === 'register') aria-current="page" @endif
                        class="rounded-md border py-2 text-center text-sm {{ $tab === 'register' ? 'border-[#e2e5ee] bg-white font-medium text-[#0e1a4a]' : 'border-transparent text-[#5b6478] hover:text-[#0e1a4a]' }}">Create
                        account</a>
                </nav>

                <div class="mt-6">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var input = document.getElementById(btn.dataset.togglePassword);
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.querySelector('[data-eye]').classList.toggle('hidden', show);
                btn.querySelector('[data-eye-off]').classList.toggle('hidden', !show);
            });
        });
    </script>
</body>

</html>
