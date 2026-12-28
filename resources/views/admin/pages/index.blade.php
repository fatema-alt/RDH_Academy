@extends('layouts.admin')
@section('title', 'Pages, Blog & SEO')
@section('heading', 'Website Pages, SEO Metadata, Redirects & Blog Workflow')

@section('content')
<div class="space-y-6 text-xs">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
        <h2 class="font-semibold text-base text-stone-900">Create Website Page with SEO &amp; Open Graph</h2>
        <form method="POST" action="{{ route('admin.pages.store') }}" class="grid md:grid-cols-3 gap-2.5">
            @csrf
            <input type="text" name="title" required placeholder="Page Title *" class="rounded-xl border px-3 py-2">
            <input type="text" name="slug" placeholder="Slug (auto if blank)" class="rounded-xl border px-3 py-2">
            <input type="text" name="meta_title" placeholder="SEO Meta Title" class="rounded-xl border px-3 py-2">
            <input type="text" name="og_title" placeholder="Open Graph Title" class="rounded-xl border px-3 py-2">
            <input type="url" name="canonical_url" placeholder="Canonical URL" class="rounded-xl border px-3 py-2">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Create Page</button>
        </form>

        <div class="divide-y divide-stone-100">
            @foreach($pages as $page)
                <form method="POST" action="{{ route('admin.pages.update', $page) }}" class="py-2.5 grid md:grid-cols-5 gap-2 items-center">
                    @csrf @method('PUT')
                    <input type="text" name="title" value="{{ $page->title }}" required class="rounded-lg border px-2 py-1">
                    <input type="text" name="slug" value="{{ $page->slug }}" required class="rounded-lg border px-2 py-1 font-mono">
                    <input type="text" name="meta_title" value="{{ $page->meta_title }}" placeholder="Meta Title" class="rounded-lg border px-2 py-1">
                    <input type="url" name="canonical_url" value="{{ $page->canonical_url }}" placeholder="Canonical URL" class="rounded-lg border px-2 py-1">
                    <div class="flex items-center justify-end gap-2">
                        <label class="inline-flex items-center gap-1"><input type="checkbox" name="is_published" value="1" @checked($page->is_published)> Live</label>
                        <button class="px-3 py-1 rounded-lg bg-stone-950 text-amber-300 font-semibold cursor-pointer">Save</button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">URL Redirects</h2>
            <form method="POST" action="{{ route('admin.redirects.store') }}" class="grid sm:grid-cols-4 gap-2">
                @csrf
                <input type="text" name="from_path" required placeholder="/old-url *" class="rounded-xl border px-3 py-2">
                <input type="text" name="to_path" required placeholder="/new-url *" class="rounded-xl border px-3 py-2">
                <select name="status_code" class="rounded-xl border px-3 py-2">
                    <option value="301">301</option>
                    <option value="302">302</option>
                </select>
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Add</button>
            </form>
            <div class="divide-y divide-stone-100">
                @foreach($redirects as $r)
                    <div class="py-2 flex justify-between items-center">
                        <span class="font-mono">{{ $r->from_path }} &rarr; {{ $r->to_path }} ({{ $r->status_code }})</span>
                        <form method="POST" action="{{ route('admin.redirects.destroy', $r) }}">
                            @csrf @method('DELETE')
                            <button title="Delete" aria-label="Delete" class="inline-flex items-center justify-center p-1 rounded border border-rose-200 text-rose-700 hover:bg-rose-50 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6h12zM10 11v6M14 11v6"/></svg>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Blog Publishing Workflow</h2>
            <div class="divide-y divide-stone-100">
                @foreach($posts as $post)
                    <form method="POST" action="{{ route('admin.posts.status', $post) }}" class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                        @csrf @method('PATCH')
                        <span class="font-semibold text-stone-900">{{ $post->title }}</span>
                        <div class="flex items-center gap-2">
                            <select name="status" class="rounded-lg border px-2 py-1">
                                @foreach(['draft', 'review', 'published', 'archived'] as $st)
                                    <option value="{{ $st }}" @selected(($post->status ?? 'published') === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            <button title="Update" aria-label="Update" class="inline-flex items-center justify-center p-1.5 rounded-lg bg-stone-950 text-amber-300 hover:bg-stone-800 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
