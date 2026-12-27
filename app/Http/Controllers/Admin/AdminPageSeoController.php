<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Page;
use App\Models\Post;
use App\Models\UrlRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminPageSeoController extends Controller
{
    public function index(): View
    {
        $pages = Page::orderBy('title')->get();
        $posts = Post::latest()->paginate(15);
        $redirects = UrlRedirect::latest()->get();

        return view('admin.pages.index', compact('pages', 'posts', 'redirects'));
    }

    public function storePage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190', 'unique:pages,slug'],
            'content' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:350'],
            'og_title' => ['nullable', 'string', 'max:190'],
            'og_description' => ['nullable', 'string', 'max:350'],
            'canonical_url' => ['nullable', 'url', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $page = Page::create(array_merge($data, [
            'slug' => !empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['title']),
            'is_published' => $request->boolean('is_published', true),
        ]));

        AuditLog::record('page.created', $page, ['slug' => $page->slug]);

        return back()->with('status', "Page '{$page->title}' created.");
    }

    public function updatePage(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:190', Rule::unique('pages', 'slug')->ignore($page->id)],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:350'],
            'og_title' => ['nullable', 'string', 'max:190'],
            'og_description' => ['nullable', 'string', 'max:350'],
            'canonical_url' => ['nullable', 'url', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $page->update(array_merge($data, [
            'slug' => Str::slug($data['slug']),
            'is_published' => $request->boolean('is_published'),
        ]));

        AuditLog::record('page.updated', $page, ['slug' => $page->slug]);

        return back()->with('status', "Page '{$page->title}' updated.");
    }

    public function updatePostStatus(Request $request, Post $post): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:draft,review,published,archived'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:350'],
        ]);

        $isPublished = $data['status'] === 'published';
        $post->update([
            'status' => $data['status'],
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($post->published_at ?? now()) : $post->published_at,
            'meta_title' => $data['meta_title'] ?? $post->meta_title,
            'meta_description' => $data['meta_description'] ?? $post->meta_description,
        ]);

        return back()->with('status', "Blog post '{$post->title}' moved to {$data['status']}.");
    }

    public function storeRedirect(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:255', 'unique:url_redirects,from_path'],
            'to_path' => ['required', 'string', 'max:255'],
            'status_code' => ['required', 'in:301,302'],
        ]);

        UrlRedirect::create([
            'from_path' => '/' . ltrim($data['from_path'], '/'),
            'to_path' => $data['to_path'],
            'status_code' => (int) $data['status_code'],
            'is_active' => true,
        ]);

        return back()->with('status', 'URL redirect added.');
    }

    public function destroyRedirect(UrlRedirect $redirect): RedirectResponse
    {
        $redirect->delete();

        return back()->with('status', 'Redirect removed.');
    }
}
