<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseType;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\Instructor;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Services\LandingPageBuilderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(LandingPageBuilderService $builder): View
    {
        $featuredCourses = Course::with(['category', 'courseType', 'instructor', 'variants'])
            ->published()
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->take(6)
            ->get();

        $categories = Category::where('is_active', true)->withCount('courses')->orderBy('sort_order')->get();
        $courseTypes = CourseType::withCount('courses')->get();
        $testimonials = Testimonial::where('is_featured', true)->orderBy('sort_order')->take(6)->get();
        $founder = Instructor::where('is_founder', true)->where('is_active', true)->first();
        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->take(6)->get();
        $recentPosts = Post::published()->latest('published_at')->take(3)->get();
        $pageSections = $builder->getSectionsForPage('home');

        return view('public.home', compact(
            'featuredCourses',
            'categories',
            'courseTypes',
            'testimonials',
            'founder',
            'faqs',
            'recentPosts',
            'pageSections'
        ));
    }

    public function about(LandingPageBuilderService $builder): View
    {
        $instructors = Instructor::where('is_active', true)->orderBy('sort_order')->get();
        $founder = Instructor::where('is_founder', true)->where('is_active', true)->first();
        $gallery = Media::where('collection', 'gallery')->latest()->take(12)->get();
        $courses = Course::with(['category', 'courseType'])->published()->orderBy('sort_order')->get();
        $testimonials = Testimonial::where('is_featured', true)->orderBy('sort_order')->take(6)->get();
        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->take(6)->get();
        $pageSections = $builder->getSectionsForPage('about');

        return view('public.about', compact(
            'instructors',
            'founder',
            'gallery',
            'courses',
            'testimonials',
            'faqs',
            'pageSections'
        ));
    }

    public function courses(Request $request, LandingPageBuilderService $builder): View
    {
        $query = Course::with(['category', 'courseType', 'instructor', 'batches', 'variants'])
            ->published();

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        if ($categorySlug = $request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($typeSlug = $request->query('type')) {
            $query->whereHas('courseType', fn ($q) => $q->where('slug', $typeSlug));
        }

        if ($request->query('sort') === 'price_asc') {
            $query->orderByRaw('COALESCE(sale_price, regular_price) ASC');
        } elseif ($request->query('sort') === 'price_desc') {
            $query->orderByRaw('COALESCE(sale_price, regular_price) DESC');
        } else {
            $query->orderBy('sort_order')->latest();
        }

        $filteredCourseTitles = ($categorySlug || $typeSlug || $search)
            ? (clone $query)->pluck('title')->all()
            : null;

        $courses = $query->paginate(12)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $courseTypes = CourseType::all();
        $testimonials = Testimonial::where('is_featured', true)
            ->when($filteredCourseTitles !== null, fn ($q) => $q->whereIn('course_title', $filteredCourseTitles))
            ->orderBy('sort_order')
            ->take(6)
            ->get();
        $pageSections = $builder->getSectionsForPage('courses');

        return view('public.courses.index', compact('courses', 'categories', 'courseTypes', 'testimonials', 'pageSections'));
    }

    public function courseShow(Course $course): View
    {
        abort_if($course->status !== 'published' && !auth()->user()?->isStaff(), 404);

        $course->load([
            'category',
            'courseType',
            'instructor',
            'variants' => fn ($q) => $q->where('is_active', true),
            'modules.lessons' => fn ($q) => $q->where('is_active', true),
            'batches' => fn ($q) => $q->whereIn('status', ['upcoming', 'ongoing'])->with('schedules'),
        ]);

        $relatedCourses = Course::published()
            ->where('category_id', $course->category_id)
            ->where('id', '!=', $course->id)
            ->take(3)
            ->get();

        $savedCfg = json_decode((string) Setting::getValue("course_page_config_{$course->id}"), true) ?: [];
        $pageConfig = array_merge([
            'show_meta_bar' => true,
            'show_what_you_get' => true,
            'show_curriculum' => true,
            'show_instructor' => true,
            'show_faqs' => true,
            'show_bottom_cta' => true,
            'certificate_label' => 'Verifiable ID',
            'what_you_get_eyebrow' => 'WHAT YOU GET',
            'what_you_get_heading' => 'Hands-on skills you can use from day one',
            'curriculum_eyebrow' => 'CURRICULUM',
            'faq_heading' => 'Questions, answered',
            'cta_heading' => 'Start learning today',
            'cta_button_text' => 'Enroll now',
        ], $savedCfg);

        return view('public.courses.show', compact('course', 'relatedCourses', 'pageConfig'));
    }

    public function blog(Request $request, LandingPageBuilderService $builder): View
    {
        $query = Post::published()->latest('published_at');
        if ($cat = $request->query('category')) {
            $query->where('category_name', $cat);
        }
        $posts = $query->paginate(9)->withQueryString();
        $categories = Post::published()->distinct()->pluck('category_name');
        $pageSections = $builder->getSectionsForPage('blog');

        return view('public.blog.index', compact('posts', 'categories', 'pageSections'));
    }

    public function blogShow(Post $post): View
    {
        abort_if(!$post->is_published && !auth()->user()?->isStaff(), 404);
        $related = Post::published()->where('id', '!=', $post->id)->latest('published_at')->take(3)->get();
        return view('public.blog.show', compact('post', 'related'));
    }

    public function contact(LandingPageBuilderService $builder): View
    {
        $pageSections = $builder->getSectionsForPage('contact');
        return view('public.contact', compact('pageSections'));
    }

    public function submitEnquiry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $enquiry = Enquiry::create($data);
        app(\App\Services\CrmService::class)->captureFromEnquiry($enquiry);

        return back()->with('status', 'Thank you! Your enquiry has been received. Our admissions team will reach out shortly.');
    }

    public function verifyCertificate(Request $request, LandingPageBuilderService $builder): View
    {
        $code = trim((string) $request->query('code'));
        $certificate = null;
        if ($code !== '') {
            $certificate = Certificate::with(['user', 'course'])
                ->where('certificate_code', $code)
                ->first();
        }
        $pageSections = $builder->getSectionsForPage('verify');

        return view('public.certificates.verify', compact('code', 'certificate', 'pageSections'));
    }

    public function page(Page $page): View
    {
        abort_if(!$page->is_published, 404);
        return view('public.page', compact('page'));
    }
}
