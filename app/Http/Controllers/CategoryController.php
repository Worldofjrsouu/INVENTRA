<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * Display a listing of supplement categories.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $categories = Category::query()
            ->withCount('products')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('categories.index', compact('categories', 'search'));
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $name = trim($validated['name']);
        $slug = $this->generateUniqueSlug($name);

        Category::create([
            'name'        => $name,
            'slug'        => $slug,
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return redirect()->route('categories.index')
            ->with('success', "Category \"{$name}\" created successfully.");
    }

    /**
     * Update the specified category in storage.
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $name = trim($validated['name']);
        $slug = $this->generateUniqueSlug($name, $category->id);

        $category->update([
            'name'        => $name,
            'slug'        => $slug,
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return redirect()->route('categories.index')
            ->with('success', "Category \"{$name}\" updated successfully.");
    }

    /**
     * Remove the specified category from storage if no products are assigned.
     */
    public function destroy(Category $category)
    {
        if ($category->products()->withTrashed()->exists()) {
            return redirect()->route('categories.index')
                ->withErrors(['category' => "Cannot delete \"{$category->name}\" because it is still referenced by active or archived products."]);
        }

        $name = $category->name;
        $category->delete();

        return redirect()->route('categories.index')
            ->with('success', "Category \"{$name}\" deleted successfully.");
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'category-' . substr(md5($name), 0, 8);
        $slug = $baseSlug;
        $suffix = 1;

        while (
            Category::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $suffix++;
        }

        return $slug;
    }
}
