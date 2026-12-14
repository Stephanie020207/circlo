<x-layouts.app title="Categories - Circlo">
    <div class="mx-auto max-w-[1400px]">
        <header class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Categories</h1>
                <p class="mt-2 text-sm text-[#5b6478] sm:text-base">
                    Students choose one category for each listing.
                </p>
            </div>
            <button type="button" onclick="document.getElementById('add-category-dialog').showModal()"
                class="inline-flex h-10 items-center gap-2 rounded-md bg-[#2146d0] px-4 text-sm font-medium text-white hover:bg-[#1b3db7]">
                <x-icon name="plus" class="size-4" />
                Add category
            </button>
        </header>

        <section class="overflow-hidden rounded-xl border border-[#e2e5ee] bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-[#fafbfc] text-[#5b6478]">
                        <tr>
                            <th scope="col" class="w-[20%] px-4 py-3 font-medium sm:px-5">Name</th>
                            <th scope="col" class="px-4 py-3 font-medium">Description</th>
                            <th scope="col" class="w-[14%] px-4 py-3 text-center font-medium">Listings</th>
                            <th scope="col" class="w-[190px] px-4 py-3 text-right font-medium sm:px-5">
                                <span class="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7eaf1]">
                        @forelse ($categories as $category)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-[#0e1a4a] sm:px-5">
                                    {{ $category->category_name }}
                                </td>
                                <td class="px-4 py-3 text-[#5b6478]">
                                    {{ $category->description ?: '—' }}
                                </td>
                                <td class="px-4 py-3 text-center text-[#0e1a4a]">{{ $category->listings_count }}</td>
                                <td class="px-4 py-3 sm:px-5">
                                    <div class="flex justify-end gap-2">
                                        <button type="button"
                                            onclick="openCategoryEditDialog(this)"
                                            data-category-id="{{ $category->id }}"
                                            data-category-name="{{ $category->category_name }}"
                                            data-category-description="{{ $category->description }}"
                                            data-update-url="{{ route('admin.categories.update', $category->id) }}"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-md border border-[#d9deeb] bg-white px-3 text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]"
                                            aria-label="Edit {{ $category->category_name }}">
                                            <svg class="size-4" viewBox="0 0 16 16" fill="none"
                                                stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                                                <path d="m10.8 2.2 3 3L5.1 14H2v-3.1l8.8-8.7Z" />
                                                <path d="m9.5 3.5 3 3" />
                                            </svg>
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category->id) }}"
                                            onsubmit="return confirm(@js('Delete the category '.$category->category_name.'?'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex h-9 items-center gap-1.5 rounded-md border border-[#f1bfbb] bg-white px-3 text-sm font-medium text-[#d8312a] hover:bg-[#fff7f6]"
                                                aria-label="Delete {{ $category->category_name }}">
                                                <x-icon name="trash" class="size-4" />
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center">
                                    <p class="font-medium text-[#0e1a4a]">No categories yet</p>
                                    <p class="mt-1 text-sm text-[#697287]">Add a category for students to use on listings.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @php
            $editCategoryId = old('_category_context') === 'edit' && is_numeric(old('_category_id'))
                ? (int) old('_category_id')
                : null;
        @endphp
        <dialog id="edit-category-dialog"
            class="m-auto w-[min(30rem,calc(100vw-2rem))] rounded-[10px] border-0 bg-white p-6 text-[#0e1a4a] shadow-xl backdrop:bg-[#0e1a4a]/40">
            <form id="edit-category-form" method="POST"
                action="{{ $editCategoryId ? route('admin.categories.update', $editCategoryId) : '#' }}"
                class="grid gap-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="_category_context" value="edit">
                <input type="hidden" id="edit-category-id" name="_category_id" value="{{ $editCategoryId }}">

                <div class="flex items-center justify-between gap-4">
                    <h2 class="text-lg font-semibold">Edit category</h2>
                    <button type="button" onclick="this.closest('dialog').close()"
                        class="grid size-8 place-items-center rounded-md text-xl text-[#687287] hover:bg-[#f4f5f8]"
                        aria-label="Close dialog">&times;</button>
                </div>

                @if ($errors->any())
                    <div class="rounded-md border border-[#f0c9c7] bg-[#fff5f4] p-3 text-sm text-[#c33c35]"
                        role="alert">
                        @foreach ($errors->all() as $message)
                            <p>{{ $message }}</p>
                        @endforeach
                    </div>
                @endif

                <label class="grid gap-1.5 text-sm font-medium" for="edit-category-name">
                    Name
                    <input id="edit-category-name" name="category_name"
                        value="{{ $editCategoryId ? old('category_name') : '' }}" required maxlength="255"
                        class="rounded-md border border-[#d9deeb] bg-white px-3 py-2.5 font-normal focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">
                </label>
                <label class="grid gap-1.5 text-sm font-medium" for="edit-category-description">
                    Description
                    <textarea id="edit-category-description" name="description" rows="4" maxlength="500"
                        class="resize-y rounded-md border border-[#d9deeb] bg-white px-3 py-2.5 font-normal focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">{{ $editCategoryId ? old('description') : '' }}</textarea>
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" onclick="this.closest('dialog').close()"
                        class="h-10 rounded-md border border-[#d9deeb] bg-white px-4 text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                        Cancel
                    </button>
                    <button type="submit"
                        class="h-10 rounded-md bg-[#2146d0] px-4 text-sm font-medium text-white hover:bg-[#1b3db7]">
                        Save changes
                    </button>
                </div>
            </form>
        </dialog>

        <dialog id="add-category-dialog"
            class="m-auto w-[min(30rem,calc(100vw-2rem))] rounded-[10px] border-0 bg-white p-6 text-[#0e1a4a] shadow-xl backdrop:bg-[#0e1a4a]/40">
            <form method="POST" action="{{ route('admin.categories.store') }}" class="grid gap-5">
                @csrf
                <input type="hidden" name="_category_context" value="create">

                <div class="flex items-center justify-between gap-4">
                    <h2 class="text-lg font-semibold">Add category</h2>
                    <button type="button" onclick="this.closest('dialog').close()"
                        class="grid size-8 place-items-center rounded-md text-xl text-[#687287] hover:bg-[#f4f5f8]"
                        aria-label="Close dialog">&times;</button>
                </div>

                @if ($errors->any())
                    <div class="rounded-md border border-[#f0c9c7] bg-[#fff5f4] p-3 text-sm text-[#c33c35]"
                        role="alert">
                        @foreach ($errors->all() as $message)
                            <p>{{ $message }}</p>
                        @endforeach
                    </div>
                @endif

                <label class="grid gap-1.5 text-sm font-medium" for="add-category-name">
                    Name
                    <input id="add-category-name" name="category_name"
                        value="{{ old('_category_context') === 'create' ? old('category_name') : '' }}" required
                        maxlength="255"
                        class="rounded-md border border-[#d9deeb] bg-white px-3 py-2.5 font-normal focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">
                </label>
                <label class="grid gap-1.5 text-sm font-medium" for="add-category-description">
                    Description
                    <textarea id="add-category-description" name="description" rows="4" maxlength="500"
                        class="resize-y rounded-md border border-[#d9deeb] bg-white px-3 py-2.5 font-normal focus:border-[#2146d0] focus:outline-none focus:ring-2 focus:ring-[#2146d0]/15">{{ old('_category_context') === 'create' ? old('description') : '' }}</textarea>
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" onclick="this.closest('dialog').close()"
                        class="h-10 rounded-md border border-[#d9deeb] bg-white px-4 text-sm font-medium text-[#0e1a4a] hover:bg-[#f8f9fc]">
                        Cancel
                    </button>
                    <button type="submit"
                        class="h-10 rounded-md bg-[#2146d0] px-4 text-sm font-medium text-white hover:bg-[#1b3db7]">
                        Add category
                    </button>
                </div>
            </form>
        </dialog>

        <script>
            window.openCategoryEditDialog = (button) => {
                const dialog = document.getElementById('edit-category-dialog');
                const form = document.getElementById('edit-category-form');
                form.action = button.dataset.updateUrl;
                form.elements.namedItem('_category_id').value = button.dataset.categoryId;
                form.elements.namedItem('category_name').value = button.dataset.categoryName;
                form.elements.namedItem('description').value = button.dataset.categoryDescription || '';
                dialog.showModal();
            };

            @if ($errors->any())
                document.addEventListener('DOMContentLoaded', () => {
                    @if (old('_category_context') === 'create')
                        document.getElementById('add-category-dialog').showModal();
                    @elseif ($editCategoryId)
                        document.getElementById('edit-category-dialog').showModal();
                    @endif
                });
            @endif
        </script>
    </div>
</x-layouts.app>
