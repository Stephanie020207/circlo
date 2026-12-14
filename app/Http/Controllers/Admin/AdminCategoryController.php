<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminCategoryController extends Controller
{
    // UI-23 Category Management
    public function index(): View
    {
        $categories = DB::table('categories')
            ->leftJoin('item_listings', 'item_listings.category_id', '=', 'categories.id')
            ->select('categories.id', 'categories.category_name', 'categories.description')
            ->selectRaw('count(item_listings.id) as listings_count')
            ->groupBy('categories.id', 'categories.category_name', 'categories.description')
            ->orderBy('categories.category_name')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($this->nameTaken($data['category_name'])) {
            return back()->withInput()->withErrors(['category_name' => 'A category with this name already exists.']);
        }

        DB::table('categories')->insert([
            'category_name' => $data['category_name'],
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'Category added.');
    }

    public function update(Request $request, int $category): RedirectResponse
    {
        $data = $this->validated($request);

        if ($this->nameTaken($data['category_name'], $category)) {
            return back()->withInput()->withErrors(['category_name' => 'A category with this name already exists.']);
        }

        DB::table('categories')->where('id', $category)->update([
            'category_name' => $data['category_name'],
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(int $category): RedirectResponse
    {
        $inUse = DB::table('item_listings')->where('category_id', $category)->exists();

        if ($inUse) {
            return back()->with('error', 'This category cannot be deleted because item listings still use it. You can edit it instead.');
        }

        DB::table('categories')->where('id', $category)->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'category_name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ], [
            'category_name.required' => 'Please enter the category name.',
        ]);
    }

    private function nameTaken(string $name, ?int $exceptId = null): bool
    {
        return DB::table('categories')
            ->whereRaw('lower(category_name) = ?', [mb_strtolower($name)])
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();
    }
}
