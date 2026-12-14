<x-layouts.auth title="Create account - Circlo" heading="Create your account"
    subheading="Use your ITS Student ID. It cannot be changed later." tab="register">

    @if (session('duplicate'))
        <x-auth.alert type="danger">
            An account with these details already exists.
            <a href="{{ route('login') }}" class="font-medium underline">Log in instead</a>
        </x-auth.alert>
    @endif

    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        <x-auth.field label="Full name" name="name" autocomplete="name" />

        <div class="grid gap-x-4 sm:grid-cols-2">
            <x-auth.field label="Student ID" name="student_id" placeholder="5026241010" autocomplete="off" />
            <x-auth.field label="Email" name="email" type="email" autocomplete="email" />
        </div>

        <x-auth.field label="Password" name="password" type="password" hint="At least 8 characters."
            autocomplete="new-password" />
        <x-auth.field label="Confirm password" name="password_confirmation" type="password"
            autocomplete="new-password" />

        <button type="submit"
            class="w-full rounded-md bg-[#2146d0] px-4 py-3 text-[15px] font-medium text-white hover:bg-[#1b3bb5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2146d0]">
            Create account
        </button>
    </form>
</x-layouts.auth>
