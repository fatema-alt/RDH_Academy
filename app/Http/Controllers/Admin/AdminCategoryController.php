<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $query = Category::with(['parent', 'children'])->withCount('courses')->orderBy('sort_order')->orderBy('name');

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        $categories = $query->paginate(20)->withQueryString();
        $parents = Category::whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.categories.index', compact('categories', 'parents', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category = Category::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
            'parent_id' => $data['parent_id'] ?? null,
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('category.created', $category, ['name' => $category->name]);

        return back()->with('status', "Category {$category->name} created.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (!empty($data['parent_id']) && (int) $data['parent_id'] === $category->id) {
            return back()->withErrors(['category' => 'A category cannot be its own parent.']);
        }

        $category->update([
            'name' => $data['name'],
            'parent_id' => $data['parent_id'] ?? null,
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('category.updated', $category, ['name' => $category->name]);

        return back()->with('status', "Category {$category->name} updated.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->courses()->exists() || $category->children()->exists()) {
            return back()->withErrors(['category' => 'Cannot delete a category that has courses or subcategories.']);
        }

        $name = $category->name;
        $category->delete();
        AuditLog::record('category.deleted', null, ['name' => $name]);

        return back()->with('status', "Category {$name} deleted.");
    }
}
