<x-layouts.app title="Request Not Found - Circlo">
    <section
        class="min-h-[256px] rounded-[10px] border border-dashed border-[#cfd5e3] bg-white px-6 py-8 sm:px-10 sm:py-10"
        aria-labelledby="missing-request-title">
        <span class="grid size-11 place-items-center rounded-md bg-[#f4f5f8] text-[#0e1a4a]">
            <x-icon name="inbox" class="size-5" />
        </span>
        <h1 id="missing-request-title" class="mt-4 text-base font-semibold">This request no longer exists</h1>
        <p class="mt-1.5 text-sm text-[#5b6478]">It may have been removed together with its listing.</p>
        <a href="{{ route('requests.index') }}"
            class="mt-5 inline-flex h-10 items-center rounded-md bg-[#2146d0] px-4 text-sm font-medium text-white hover:bg-[#1b3db7]">
            Back to Incoming requests
        </a>
    </section>
</x-layouts.app>
