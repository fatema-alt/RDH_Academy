<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Media;
use App\Services\LandingPageBuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminLandingBuilderController extends Controller
{
    public function index(Request $request, LandingPageBuilderService $builder): View
    {
        $pages = $builder->availablePages();
        $activePage = $builder->normalizePage((string) $request->query('page', 'home'));
        $sections = $builder->getSectionsForPage($activePage);
        $mediaItems = Media::latest()->take(60)->get(['id', 'title', 'file_path', 'mime_type']);

        return view('admin.landing-builder', compact('sections', 'pages', 'activePage', 'mediaItems'));
    }

    public function save(Request $request, LandingPageBuilderService $builder): RedirectResponse
    {
        $data = $request->validate([
            'page' => ['nullable', 'string'],
            'sections_json' => ['required', 'string'],
            'founder_image_file' => ['nullable', 'image', 'max:5120'],
        ]);

        $page = $builder->normalizePage((string) ($data['page'] ?? 'free-session'));

        $sections = json_decode($data['sections_json'], true);
        if (!is_array($sections)) {
            return back()->withErrors(['sections_json' => 'Invalid builder data.']);
        }

        if ($request->hasFile('founder_image_file')) {
            $storedPath = $request->file('founder_image_file')->store('landing', 'public');
            foreach ($sections as &$section) {
                if (in_array($section['id'] ?? '', ['founder_intro', 'home_founder'], true)) {
                    $section['image'] = '/storage/' . $storedPath;
                }
            }
            unset($section);
        }

        $builder->saveSectionsForPage($page, $sections);
        AuditLog::record('landing_builder.updated', null, [
            'page' => $page,
            'section_count' => count($sections),
        ]);

        return redirect()
            ->route('admin.landing-builder', ['page' => $page])
            ->with('status', ucfirst(str_replace('-', ' ', $page)) . ' sections published and live preview updated.');
    }

    public function reset(Request $request, LandingPageBuilderService $builder): RedirectResponse
    {
        $page = $builder->normalizePage((string) $request->input('page', 'free-session'));
        $builder->resetPageToDefault($page);
        AuditLog::record('landing_builder.reset', null, ['page' => $page]);

        return redirect()
            ->route('admin.landing-builder', ['page' => $page])
            ->with('status', ucfirst(str_replace('-', ' ', $page)) . ' reset to default template.');
    }

    public function uploadMedia(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
        ]);

        $file = $request->file('file');
        $path = $file->store('media/builder', 'public');

        $media = Media::create([
            'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_path' => $path,
            'disk' => 'public',
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'collection' => 'general',
        ]);

        AuditLog::record('landing_builder.media_uploaded', $media, ['file_path' => $path]);

        return response()->json([
            'id' => $media->id,
            'title' => $media->title,
            'file_path' => $media->file_path,
            'url' => '/storage/' . $path,
            'mime' => $file->getMimeType(),
            'name' => $file->getClientOriginalName(),
        ]);
    }
}
