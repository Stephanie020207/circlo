<x-layouts.auth title="Log in - Circlo" heading="Welcome back" subheading="Log in with your ITS email or Student ID."
    tab="login">

    @if (session('status'))
        <x-auth.alert type="success">{{ session('status') }}</x-auth.alert>
    @endif

    @if ($expired)
        <x-auth.alert type="warning">Your session has expired. Log in again.</x-auth.alert>
    @elseif ($needsLogin)
        <x-auth.alert type="info">Log in to continue.</x-auth.alert>
    @endif

    @foreach (['credentials', 'account'] as $key)
        @if ($errors->has($key))
            <x-auth.alert type="danger">{{ $errors->first($key) }}</x-auth.alert>
        @endif
    @endforeach

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <x-auth.field label="Email or Student ID" name="login" placeholder="5026241010 or name@student.its.ac.id"
            autocomplete="username" />
        <x-auth.field label="Password" name="password" type="password" autocomplete="current-password" />

        <button type="submit"
            class="w-full rounded-md bg-[#2146d0] px-4 py-3 text-[15px] font-medium text-white hover:bg-[#1b3bb5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2146d0]">
            Log in
        </button>
    </form>
</x-layouts.auth>
