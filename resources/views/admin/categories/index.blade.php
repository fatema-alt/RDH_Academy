@extends('layouts.admin')
@section('title', 'Categories & Subcategories')
@section('heading', 'Course Categories & Subcategories')

@section('content')
<div class="space-y-6 text-xs">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
        <h2 class="font-semibold text-base text-stone-900">Add Category / Subcategory</h2>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="grid md:grid-cols-5 gap-3">
            @csrf
            <input type="text" name="name" required placeholder="Category Name *" class="rounded-xl border px-3 py-2">
            <select name="parent_id" class="rounded-xl border px-3 py-2">
                <option value="">Top-Level Category</option>
                @foreach($parents as $parent)
                    <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                @endforeach
            </select>
            <input type="text" name="description" placeholder="Short description" class="rounded-xl border px-3 py-2">
            <input type="number" name="sort_order" value="0" min="0" placeholder="Sort" class="rounded-xl border px-3 py-2">
            <div class="flex items-center justify-between gap-2">
                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-stone-300 text-amber-600"> Active
                </label>
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-700 cursor-pointer">Create</button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-4 flex items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="flex items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search categories..." class="rounded-xl border px-3 py-2 w-64">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Parent</th>
                    <th class="px-4 py-3">Courses</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($categories as $category)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-stone-900">{{ $category->name }}</td>
                        <td class="px-4 py-3 text-stone-500">{{ $category->parent?->name ?? 'Top-Level' }}</td>
                        <td class="px-4 py-3">{{ $category->courses_count }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $category->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-700' }}">
                                {{ $category->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Delete category {{ $category->name }}?');">
                                @csrf @method('DELETE')
                                <button title="Delete" aria-label="Delete" class="inline-flex items-center justify-center p-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6h12zM10 11v6M14 11v6"/></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-stone-500">No categories found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $categories->links() }}
</div>
@endsection
