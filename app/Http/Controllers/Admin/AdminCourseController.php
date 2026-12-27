<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\CourseType;
use App\Models\CourseVariant;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\Media;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminCourseController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Course::class);

        $query = Course::with(['category', 'courseType', 'instructor', 'variants'])
            ->withCount(['lessons', 'enrollments'])
            ->latest();

        if (auth()->user()->isScopedTrainer()) {
            $query->whereIn('id', auth()->user()->assignedCourseIds());
        }

        $courses = $query->paginate(15);
        return view('admin.courses.index', compact('courses'));
    }

    public function create(): View
    {
        Gate::authorize('create', Course::class);
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $courseTypes = CourseType::all();
        $instructors = Instructor::all();
        $mediaItems = Media::latest()->get();
        return view('admin.courses.create', compact('categories', 'courseTypes', 'instructors', 'mediaItems'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Course::class);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'category_id' => ['required', 'exists:categories,id'],
            'course_type_id' => ['required', 'exists:course_types,id'],
            'instructor_id' => ['nullable', 'exists:instructors,id'],
            'short_description' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string'],
            'duration' => ['nullable', 'string', 'max:100'],
            'level' => ['required', 'string', 'max:60'],
            'delivery_format' => ['nullable', 'string', 'max:120'],
            'regular_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'access_duration_days' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', 'in:draft,review,published,archived'],
            'is_featured' => ['sometimes', 'boolean'],
            'thumbnail' => ['nullable', 'image', 'max:5120'],
            'thumbnail_path' => ['nullable', 'string', 'max:255'],
        ]);

        $data['slug'] = Str::slug($data['title']) . '-' . Str::lower(Str::random(4));
        $data['is_featured'] = $request->boolean('is_featured');
        abort_if($data['status'] === 'published' && !auth()->user()->hasAnyPermission('courses.publish|courses.manage'), 403, 'You do not have permission to publish courses.');

        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $path = $file->store('media/covers', 'public');
            Media::create([
                'title' => $data['title'] . ' Cover',
                'file_path' => $path,
                'disk' => 'public',
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'collection' => 'course_cover',
            ]);
            $data['thumbnail'] = $path;
        } elseif ($request->boolean('remove_thumbnail')) {
            $data['thumbnail'] = null;
        } elseif (!empty($data['thumbnail_path'])) {
            $data['thumbnail'] = $data['thumbnail_path'];
        }
        unset($data['thumbnail_path']);

        $course = Course::create($data);
        AuditLog::record('course.created', $course, ['title' => $course->title]);

        return redirect()->route('admin.courses.edit', $course)->with('status', 'Course created! Add modules and tutorial links below.');
    }

    public function edit(Course $course): View
    {
        Gate::authorize('view', $course);
        $course->load(['modules.lessons.resources', 'batches.students.user', 'variants']);
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $courseTypes = CourseType::all();
        $instructors = Instructor::all();
        $mediaItems = Media::latest()->get();
        $pageConfig = json_decode((string) Setting::getValue("course_page_config_{$course->id}"), true) ?: [];

        return view('admin.courses.edit', compact('course', 'categories', 'courseTypes', 'instructors', 'mediaItems', 'pageConfig'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'category_id' => ['required', 'exists:categories,id'],
            'course_type_id' => ['required', 'exists:course_types,id'],
            'instructor_id' => ['nullable', 'exists:instructors,id'],
            'short_description' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string'],
            'duration' => ['nullable', 'string', 'max:100'],
            'level' => ['required', 'string', 'max:60'],
            'delivery_format' => ['nullable', 'string', 'max:120'],
            'regular_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'access_duration_days' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', 'in:draft,review,published,archived'],
            'is_featured' => ['sometimes', 'boolean'],
            'thumbnail' => ['nullable', 'image', 'max:5120'],
            'thumbnail_path' => ['nullable', 'string', 'max:255'],
            'learning_outcomes_text' => ['nullable', 'string'],
            'target_audience_text' => ['nullable', 'string'],
            'faqs_text' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:350'],
        ]);

        $data['is_featured'] = $request->boolean('is_featured');
        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $path = $file->store('media/covers', 'public');
            Media::create([
                'title' => $data['title'] . ' Cover',
                'file_path' => $path,
                'disk' => 'public',
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'collection' => 'course_cover',
            ]);
            $data['thumbnail'] = $path;
        } elseif ($request->boolean('remove_thumbnail')) {
            $data['thumbnail'] = null;
        } elseif (!empty($data['thumbnail_path'])) {
            $data['thumbnail'] = $data['thumbnail_path'];
        }

        if ($request->input('save_action') === 'draft') {
            $data['status'] = 'draft';
        } elseif ($request->input('save_action') === 'publish') {
            $data['status'] = 'published';
        }

        if ($request->has('learning_outcomes_text')) {
            $data['learning_outcomes'] = array_values(array_filter(array_map('trim', explode("\n", (string) $data['learning_outcomes_text']))));
        }
        if ($request->has('target_audience_text')) {
            $data['target_audience'] = array_values(array_filter(array_map('trim', explode("\n", (string) $data['target_audience_text']))));
        }
        if ($request->has('faq_q') && is_array($request->input('faq_q'))) {
            $faqs = [];
            $qs = $request->input('faq_q', []);
            $as = $request->input('faq_a', []);
            foreach ($qs as $idx => $q) {
                $qTrim = trim((string) $q);
                $aTrim = trim((string) ($as[$idx] ?? ''));
                if ($qTrim !== '' || $aTrim !== '') {
                    $faqs[] = ['q' => $qTrim, 'a' => $aTrim];
                }
            }
            $data['faqs'] = $faqs;
        } elseif ($request->has('faqs_text')) {
            $faqs = [];
            foreach (array_filter(array_map('trim', explode("\n", (string) $data['faqs_text']))) as $line) {
                $parts = explode('::', $line, 2);
                if (count($parts) === 2) {
                    $faqs[] = ['q' => trim($parts[0]), 'a' => trim($parts[1])];
                }
            }
            $data['faqs'] = $faqs;
        }

        unset($data['thumbnail_path'], $data['learning_outcomes_text'], $data['target_audience_text'], $data['faqs_text']);

        if ($request->has('page_config') && is_array($request->input('page_config'))) {
            $cfg = $request->input('page_config');
            $normalized = [
                'show_meta_bar' => !empty($cfg['show_meta_bar']),
                'show_what_you_get' => !empty($cfg['show_what_you_get']),
                'show_curriculum' => !empty($cfg['show_curriculum']),
                'show_instructor' => !empty($cfg['show_instructor']),
                'show_faqs' => !empty($cfg['show_faqs']),
                'show_bottom_cta' => !empty($cfg['show_bottom_cta']),
                'certificate_label' => trim((string) ($cfg['certificate_label'] ?? 'Verifiable ID')),
                'what_you_get_eyebrow' => trim((string) ($cfg['what_you_get_eyebrow'] ?? 'WHAT YOU GET')),
                'what_you_get_heading' => trim((string) ($cfg['what_you_get_heading'] ?? 'Hands-on skills you can use from day one')),
                'curriculum_eyebrow' => trim((string) ($cfg['curriculum_eyebrow'] ?? 'CURRICULUM')),
                'faq_heading' => trim((string) ($cfg['faq_heading'] ?? 'Questions, answered')),
                'cta_heading' => trim((string) ($cfg['cta_heading'] ?? 'Start learning today')),
                'cta_button_text' => trim((string) ($cfg['cta_button_text'] ?? 'Enroll now')),
            ];
            Setting::setValue("course_page_config_{$course->id}", json_encode($normalized, JSON_UNESCAPED_UNICODE), 'course_pages');
        }

        $course->update($data);
        AuditLog::record('course.updated', $course, ['title' => $course->title, 'status' => $course->status]);

        return back()->with('status', 'Course & details page settings updated.');
    }

    public function destroyLesson(Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('update', $course);
        abort_unless($lesson->course_id === $course->id, 404);
        $lesson->delete();
        AuditLog::record('lesson.deleted', $lesson, ['course_id' => $course->id]);

        return back()->with('status', 'Lesson removed.')->with('active_step', 4);
    }

    public function storeVariant(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:300'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'access_duration_days' => ['nullable', 'integer', 'min:1'],
        ]);

        CourseVariant::create(array_merge($data, [
            'course_id' => $course->id,
            'is_active' => true,
            'sort_order' => $course->variants()->count() + 1,
        ]));

        return back()->with('status', 'Course price option added.')->with('active_step', (int) $request->input('active_step', 1));
    }

    public function generateVariants(Request $request, Course $course): RedirectResponse
    {
        $names = $request->input('attr_name', []);
        $valuesList = $request->input('attr_values', []);

        $attributes = [];
        foreach ($names as $idx => $rawName) {
            $name = trim((string) $rawName);
            $vals = array_values(array_unique(array_filter(array_map(
                'trim',
                explode(',', (string) ($valuesList[$idx] ?? ''))
            ))));
            if ($name !== '' && !empty($vals)) {
                $attributes[] = ['name' => $name, 'values' => $vals];
            }
        }

        $course->update(['attributes' => $attributes]);

        if (empty($attributes)) {
            return back()->with('status', 'Attributes cleared.')->with('active_step', 1);
        }

        // Cartesian product of all attribute values
        $combinations = [[]];
        foreach ($attributes as $attr) {
            $next = [];
            foreach ($combinations as $combo) {
                foreach ($attr['values'] as $val) {
                    $next[] = array_merge($combo, [$attr['name'] => $val]);
                }
            }
            $combinations = $next;
        }

        $existingByName = $course->variants()->get()->keyBy('name');
        $sort = 1;
        foreach ($combinations as $combo) {
            $variantName = implode(' / ', array_values($combo));
            $existing = $existingByName->get($variantName);
            if ($existing) {
                $existing->update([
                    'attribute_values' => $combo,
                    'sort_order' => $sort++,
                ]);
            } else {
                CourseVariant::create([
                    'course_id' => $course->id,
                    'name' => $variantName,
                    'attribute_values' => $combo,
                    'price' => $course->regular_price ?? 0,
                    'sale_price' => $course->sale_price,
                    'is_active' => true,
                    'sort_order' => $sort++,
                ]);
            }
        }

        AuditLog::record('course.variants_generated', $course, ['count' => count($combinations)]);

        return back()->with('status', count($combinations) . ' variant(s) generated from attributes. Set each variant price below.')->with('active_step', 1);
    }

    public function updateVariant(Request $request, Course $course, CourseVariant $variant): RedirectResponse
    {
        abort_unless($variant->course_id === $course->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:300'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'access_duration_days' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $variant->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'sale_price' => $data['sale_price'] ?? null,
            'access_duration_days' => $data['access_duration_days'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $variant->is_active,
        ]);

        return back()->with('status', 'Course price option updated.')->with('active_step', (int) $request->input('active_step', 1));
    }

    public function destroyVariant(Request $request, Course $course, CourseVariant $variant): RedirectResponse
    {
        abort_unless($variant->course_id === $course->id, 404);
        $variant->delete();

        return back()->with('status', 'Course price option removed.')->with('active_step', (int) $request->input('active_step', 1));
    }

    public function storeModule(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
        ]);

        $module = CourseModule::create([
            'course_id' => $course->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'sort_order' => $course->modules()->count() + 1,
        ]);

        AuditLog::record('module.created', $module, ['course_id' => $course->id]);

        return back()->with('status', 'Module added.')->with('active_step', 4);
    }

    public function updateModule(Request $request, Course $course, CourseModule $module): RedirectResponse
    {
        abort_unless($module->course_id === $course->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $module->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? $module->sort_order,
        ]);

        AuditLog::record('module.updated', $module, ['course_id' => $course->id]);

        return back()->with('status', 'Module updated.')->with('active_step', 4);
    }

    public function reorderModules(Request $request, Course $course)
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        foreach (array_values($data['order']) as $idx => $moduleId) {
            CourseModule::where('course_id', $course->id)
                ->where('id', $moduleId)
                ->update(['sort_order' => $idx + 1]);
        }

        return response()->json(['ok' => true]);
    }

    public function destroyModule(Course $course, CourseModule $module): RedirectResponse
    {
        abort_unless($module->course_id === $course->id, 404);
        $module->delete();
        AuditLog::record('module.deleted', $module, ['course_id' => $course->id]);

        return back()->with('status', 'Module removed.')->with('active_step', 4);
    }

    public function storeLesson(Request $request, Course $course, CourseModule $module): RedirectResponse
    {
        abort_unless($module->course_id === $course->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'video_provider' => ['required', 'in:external_url,hls_url,bunny,vimeo,youtube'],
            'video_url' => ['required', 'url', 'max:1000'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
            'is_preview' => ['sometimes', 'boolean'],
        ]);

        $lesson = Lesson::create([
            'course_id' => $course->id,
            'course_module_id' => $module->id,
            'title' => $data['title'],
            'slug' => Str::slug($data['title']) . '-' . Str::lower(Str::random(4)),
            'description' => $data['description'] ?? null,
            'video_provider' => $data['video_provider'],
            'video_path' => $data['video_url'],
            'duration_seconds' => $data['duration_seconds'] ?? 300,
            'is_preview' => $request->boolean('is_preview'),
            'sort_order' => $module->lessons()->count() + 1,
        ]);

        AuditLog::record('lesson.created', $lesson, [
            'course_id' => $course->id,
            'video_provider' => $data['video_provider'],
        ]);

        return back()->with('status', 'Tutorial lesson link added.')->with('active_step', 4);
    }

    public function updateLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        abort_unless($lesson->course_id === $course->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'course_module_id' => ['required', 'integer', 'exists:course_modules,id'],
            'description' => ['nullable', 'string'],
            'video_provider' => ['required', 'in:external_url,hls_url,bunny,vimeo,youtube,local_private'],
            'video_url' => ['nullable', 'string', 'max:1000'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'is_preview' => ['sometimes', 'boolean'],
        ]);

        $targetModule = CourseModule::where('id', $data['course_module_id'])
            ->where('course_id', $course->id)
            ->firstOrFail();

        $lesson->update([
            'course_module_id' => $targetModule->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'video_provider' => $data['video_provider'],
            'video_path' => filled($data['video_url'] ?? null) ? trim($data['video_url']) : null,
            'duration_seconds' => $data['duration_seconds'] ?? $lesson->duration_seconds,
            'sort_order' => $data['sort_order'] ?? $lesson->sort_order,
            'is_preview' => $request->boolean('is_preview'),
        ]);

        AuditLog::record('lesson.updated', $lesson, [
            'course_id' => $course->id,
            'video_provider' => $data['video_provider'],
        ]);

        return back()->with('status', 'Lesson updated.')->with('active_step', 4);
    }

    public function reorderLessons(Request $request, Course $course, CourseModule $module)
    {
        abort_unless($module->course_id === $course->id, 404);

        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        foreach (array_values($data['order']) as $idx => $lessonId) {
            Lesson::where('course_id', $course->id)
                ->where('course_module_id', $module->id)
                ->where('id', $lessonId)
                ->update(['sort_order' => $idx + 1]);
        }

        return response()->json(['ok' => true]);
    }

    public function storeBatch(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'seat_limit' => ['required', 'integer', 'min:1'],
            'instructor_id' => ['nullable', 'exists:instructors,id'],
            'venue' => ['nullable', 'string', 'max:255'],
            'meeting_link' => ['nullable', 'string', 'max:255'],
        ]);

        $batch = Batch::create(array_merge($data, ['course_id' => $course->id, 'status' => 'upcoming']));
        AuditLog::record('batch.created', $batch, ['course_id' => $course->id]);

        return back()->with('status', 'Batch created.')->with('active_step', 5);
    }

    public function destroyBatch(Course $course, Batch $batch): RedirectResponse
    {
        Gate::authorize('delete', $batch);
        abort_unless($batch->course_id === $course->id, 404);
        AuditLog::record('batch.deleted', $batch, ['course_id' => $course->id, 'name' => $batch->name]);
        $batch->delete();

        return back()->with('status', 'Batch removed.')->with('active_step', 5);
    }

    public function updateDriveLink(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate([
            'drive_link_title' => ['nullable', 'string', 'max:190'],
            'drive_link' => ['nullable', 'url', 'max:1000'],
        ]);

        $course->update([
            'drive_link_title' => !empty($data['drive_link_title']) ? trim($data['drive_link_title']) : null,
            'drive_link' => !empty($data['drive_link']) ? trim($data['drive_link']) : null,
        ]);

        AuditLog::record('course.drive_link_updated', $course, ['has_link' => !empty($course->drive_link)]);

        return back()->with('status', 'Course Google Drive link updated.')->with('active_step', 4);
    }

    public function markAttendance(Request $request, Batch $batch): RedirectResponse
    {
        Gate::authorize('update', $batch);
        $data = $request->validate([
            'session_date' => ['required', 'date'],
            'statuses' => ['required', 'array'],
        ]);

        foreach ($data['statuses'] as $userId => $status) {
            if (in_array($status, ['present', 'absent', 'late', 'excused'], true)) {
                Attendance::updateOrCreate(
                    ['batch_id' => $batch->id, 'user_id' => (int) $userId, 'session_date' => $data['session_date']],
                    ['status' => $status]
                );
            }
        }

        AuditLog::record('batch.attendance_marked', $batch, ['session_date' => $data['session_date']]);

        return back()->with('status', 'Batch attendance saved.')->with('active_step', 5);
    }

    public function storeResource(Request $request, Lesson $lesson): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'file' => ['nullable', 'file', 'max:20480', 'required_without:drive_url'],
            'drive_url' => ['nullable', 'url', 'max:1000', 'required_without:file'],
        ]);

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('resources', 'local');
            LessonResource::create([
                'lesson_id' => $lesson->id,
                'title' => $data['title'],
                'file_path' => $path,
                'file_type' => $request->file('file')->getClientOriginalExtension(),
                'file_size' => $request->file('file')->getSize(),
                'is_watermarkable' => true,
            ]);

            return back()->with('status', 'Private downloadable resource attached.')->with('active_step', 4);
        }

        $driveUrl = trim((string) $data['drive_url']);
        $isDrive = str_contains(strtolower($driveUrl), 'drive.google.com') || str_contains(strtolower($driveUrl), 'docs.google.com');

        LessonResource::create([
            'lesson_id' => $lesson->id,
            'title' => $data['title'],
            'file_path' => $driveUrl,
            'file_type' => $isDrive ? 'drive' : 'link',
            'file_size' => 0,
            'is_watermarkable' => false,
        ]);

        return back()->with('status', 'Drive / external material link attached.')->with('active_step', 4);
    }

    public function updateResource(Request $request, Lesson $lesson, LessonResource $resource): RedirectResponse
    {
        abort_unless($resource->lesson_id === $lesson->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'file' => ['nullable', 'file', 'max:20480'],
            'drive_url' => ['nullable', 'url', 'max:1000'],
        ]);

        $updates = ['title' => $data['title']];
        if ($request->hasFile('file')) {
            if ($resource->file_path && !filter_var($resource->file_path, FILTER_VALIDATE_URL) && \Illuminate\Support\Facades\Storage::disk('local')->exists($resource->file_path)) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($resource->file_path);
            }
            $updates['file_path'] = $request->file('file')->store('resources', 'local');
            $updates['file_type'] = $request->file('file')->getClientOriginalExtension();
            $updates['file_size'] = $request->file('file')->getSize();
            $updates['is_watermarkable'] = true;
        } elseif (!empty($data['drive_url'])) {
            if ($resource->file_path && !filter_var($resource->file_path, FILTER_VALIDATE_URL) && \Illuminate\Support\Facades\Storage::disk('local')->exists($resource->file_path)) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($resource->file_path);
            }
            $driveUrl = trim((string) $data['drive_url']);
            $isDrive = str_contains(strtolower($driveUrl), 'drive.google.com') || str_contains(strtolower($driveUrl), 'docs.google.com');
            $updates['file_path'] = $driveUrl;
            $updates['file_type'] = $isDrive ? 'drive' : 'link';
            $updates['file_size'] = 0;
            $updates['is_watermarkable'] = false;
        }

        $resource->update($updates);
        AuditLog::record('resource.updated', $resource, ['lesson_id' => $lesson->id]);

        return back()->with('status', 'Module material updated.')->with('active_step', 4);
    }

    public function destroyResource(Lesson $lesson, LessonResource $resource): RedirectResponse
    {
        abort_unless($resource->lesson_id === $lesson->id, 404);

        if ($resource->file_path && !filter_var($resource->file_path, FILTER_VALIDATE_URL) && \Illuminate\Support\Facades\Storage::disk('local')->exists($resource->file_path)) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($resource->file_path);
        }

        $resource->delete();
        AuditLog::record('resource.deleted', $resource, ['lesson_id' => $lesson->id]);

        return back()->with('status', 'Module material removed.')->with('active_step', 4);
    }
}
