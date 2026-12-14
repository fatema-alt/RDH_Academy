<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseType;
use App\Models\Faq;
use App\Models\Instructor;
use App\Models\Media;
use App\Models\Post;
use App\Models\Testimonial;
use App\Services\LandingPageBuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

    public function preview(Request $request, LandingPageBuilderService $builder): Response
    {
        $data = $request->validate([
            'page' => ['nullable', 'string'],
            'sections_json' => ['required', 'string'],
        ]);

        $page = $builder->normalizePage((string) ($data['page'] ?? 'home'));
        $decoded = json_decode($data['sections_json'], true);
        $pageSections = is_array($decoded) ? $decoded : $builder->getSectionsForPage($page);

        $html = match ($page) {
            'home' => view('public.home', [
                'featuredCourses' => Course::with(['category', 'courseType', 'instructor', 'variants'])
                    ->published()->where('is_featured', true)->orderBy('sort_order')->take(6)->get(),
                'categories' => Category::where('is_active', true)->withCount('courses')->orderBy('sort_order')->get(),
                'courseTypes' => CourseType::withCount('courses')->get(),
                'testimonials' => Testimonial::where('is_featured', true)->orderBy('sort_order')->take(6)->get(),
                'founder' => Instructor::where('is_founder', true)->where('is_active', true)->first(),
                'faqs' => Faq::where('is_active', true)->orderBy('sort_order')->take(6)->get(),
                'recentPosts' => Post::published()->latest('published_at')->take(3)->get(),
                'pageSections' => $pageSections,
            ])->render(),
            'about' => view('public.about', [
                'instructors' => Instructor::where('is_active', true)->orderBy('sort_order')->get(),
                'founder' => Instructor::where('is_founder', true)->where('is_active', true)->first(),
                'gallery' => Media::where('collection', 'gallery')->latest()->take(12)->get(),
                'courses' => Course::with(['category', 'courseType'])->published()->orderBy('sort_order')->get(),
                'testimonials' => Testimonial::where('is_featured', true)->orderBy('sort_order')->take(6)->get(),
                'faqs' => Faq::where('is_active', true)->orderBy('sort_order')->take(6)->get(),
                'pageSections' => $pageSections,
            ])->render(),
            'courses' => view('public.courses.index', [
                'courses' => Course::with(['category', 'courseType', 'instructor', 'batches', 'variants'])->published()->orderBy('sort_order')->paginate(12),
                'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
                'courseTypes' => CourseType::all(),
                'pageSections' => $pageSections,
            ])->render(),
            'contact' => view('public.contact', [
                'pageSections' => $pageSections,
            ])->render(),
            'blog' => view('public.blog.index', [
                'posts' => Post::published()->latest('published_at')->paginate(9),
                'categories' => Post::published()->distinct()->pluck('category_name'),
                'pageSections' => $pageSections,
            ])->render(),
            'verify' => view('public.certificates.verify', [
                'code' => '',
                'certificate' => null,
                'pageSections' => $pageSections,
            ])->render(),
            default => (function () use ($pageSections) {
                $course = Course::with(['instructor', 'batches.schedules', 'modules.lessons'])
                    ->where('slug', 'free-beautification-career-session')
                    ->first() ?? Course::with(['instructor', 'batches.schedules', 'modules.lessons'])->first();

                return view('public.free-session', [
                    'course' => $course,
                    'batch' => $course?->batches()->whereIn('status', ['upcoming', 'ongoing'])->latest()->first(),
                    'founder' => Instructor::where('is_founder', true)->first(),
                    'testimonials' => Testimonial::where('is_featured', true)->orderBy('sort_order')->take(3)->get(),
                    'sections' => $pageSections,
                ])->render();
            })(),
        };

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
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
