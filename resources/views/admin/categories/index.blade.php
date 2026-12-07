<x-layouts.app title="Categories - Circlo">
    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Categories</h1>
    <p class="text-slate-500 mb-4">{{ $categories->count() }} {{ Str::plural('category', $categories->count()) }}</p>

    {{-- UI-23 Category Management Page --}}
    @if ($errors->any())
        <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700 mb-4 max-w-6xl">
            @foreach ($errors->all() as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.categories.store') }}"
        class="bg-white rounded-xl shadow p-5 mb-6 max-w-6xl">
        @csrf
        <h2 class="font-semibold mb-3">Add category</h2>
        <div class="grid gap-x-4 md:grid-cols-2">
            <x-input label="Category name" name="category_name" />
            <x-input label="Description (optional)" name="description" />
        </div>
        <x-button type="submit">Add Category</x-button>
    </form>

    <div class="max-w-6xl">
        @forelse ($categories as $c)
            <div class="bg-white rounded-xl shadow p-4 mb-3">
                <form method="POST" action="{{ route('admin.categories.update', $c->id) }}"
                    class="flex flex-col gap-3 md:flex-row md:items-center">
                    @csrf
                    @method('PUT')
                    <input name="category_name" value="{{ $c->category_name }}" aria-label="Category name"
                        class="md:w-56 border border-slate-300 rounded-lg px-3 py-2 bg-white">
                    <input name="description" value="{{ $c->description }}" aria-label="Description"
                        placeholder="Description" class="flex-1 border border-slate-300 rounded-lg px-3 py-2 bg-white">
                    <span class="text-xs text-slate-500 whitespace-nowrap">{{ $c->listings_count }}
                        {{ Str::plural('listing', $c->listings_count) }}</span>
                    <button type="submit" class="text-sm rounded-lg px-3 py-2 border hover:bg-slate-50">Save</button>
                </form>

                <form method="POST" action="{{ route('admin.categories.destroy', $c->id) }}" class="mt-2 text-right"
                    onsubmit="return confirm(@js('Delete the category ' . $c->category_name . '?'))">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="text-sm rounded-lg px-3 py-1 bg-red-100 text-red-700 hover:bg-red-200">Delete</button>
                </form>
            </div>
        @empty
            <div class="bg-white rounded-xl shadow p-8 text-center text-slate-500">There are no categories yet. Add the
                first one above.</div>
        @endforelse
    </div>
</x-layouts.app>
