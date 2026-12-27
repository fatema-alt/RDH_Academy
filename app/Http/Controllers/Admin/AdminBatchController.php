<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\BatchSchedule;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Instructor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminBatchController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = Batch::with(['course', 'instructor'])->withCount(['students', 'classSessions'])->latest();

        if (auth()->user()->isScopedTrainer()) {
            $courseIds = auth()->user()->assignedCourseIds();
            $instructorId = auth()->user()->instructorProfile?->id;
            $query->where(function ($q) use ($courseIds, $instructorId) {
                $q->whereIn('course_id', $courseIds ?: [-1]);
                if ($instructorId) {
                    $q->orWhere('instructor_id', $instructorId);
                }
            });
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        $batches = $query->paginate(15)->withQueryString();
        $courses = Course::orderBy('title')->get();
        $instructors = Instructor::where('is_active', true)->orderBy('name')->get();

        return view('admin.batches.index', compact('batches', 'courses', 'instructors', 'status', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'instructor_id' => ['nullable', 'exists:instructors,id'],
            'name' => ['required', 'string', 'max:190'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'seat_limit' => ['required', 'integer', 'min:1'],
            'venue' => ['nullable', 'string', 'max:255'],
            'meeting_link' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:upcoming,ongoing,completed,cancelled'],
        ]);

        $course = Course::findOrFail($data['course_id']);
        Gate::authorize('update', $course);

        $batch = Batch::create($data);
        AuditLog::record('batch.created', $batch, ['course_id' => $batch->course_id, 'name' => $batch->name]);

        return redirect()->route('admin.batches.show', $batch)->with('status', "Batch {$batch->name} created.");
    }

    public function show(Batch $batch): View
    {
        Gate::authorize('view', $batch);

        $batch->load(['course', 'instructor', 'schedules', 'classSessions.instructor', 'students.user', 'attendances']);
        $instructors = Instructor::where('is_active', true)->orderBy('name')->get();

        $attendanceSummary = $batch->students->mapWithKeys(function ($bs) use ($batch) {
            $records = $batch->attendances->where('user_id', $bs->user_id);
            $total = $records->count();
            $present = $records->whereIn('status', ['present', 'late', 'excused'])->count();
            $pct = $total > 0 ? round(($present / $total) * 100) : 100;

            return [$bs->user_id => ['total' => $total, 'present' => $present, 'percentage' => $pct]];
        });

        return view('admin.batches.show', compact('batch', 'instructors', 'attendanceSummary'));
    }

    public function update(Request $request, Batch $batch): RedirectResponse
    {
        Gate::authorize('update', $batch);

        $data = $request->validate([
            'instructor_id' => ['nullable', 'exists:instructors,id'],
            'name' => ['required', 'string', 'max:190'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'seat_limit' => ['required', 'integer', 'min:1'],
            'venue' => ['nullable', 'string', 'max:255'],
            'meeting_link' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:upcoming,ongoing,completed,cancelled'],
        ]);

        $batch->update($data);
        AuditLog::record('batch.updated', $batch, ['status' => $batch->status]);

        return back()->with('status', 'Batch details updated.');
    }

    public function storeSchedule(Request $request, Batch $batch): RedirectResponse
    {
        Gate::authorize('update', $batch);

        $data = $request->validate([
            'day_of_week' => ['required', 'string', 'max:20'],
            'start_time' => ['required', 'string', 'max:20'],
            'end_time' => ['required', 'string', 'max:20'],
            'topic' => ['nullable', 'string', 'max:190'],
        ]);

        BatchSchedule::create(array_merge($data, ['batch_id' => $batch->id]));

        return back()->with('status', 'Weekly schedule slot added.');
    }

    public function storeSession(Request $request, Batch $batch): RedirectResponse
    {
        Gate::authorize('update', $batch);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'instructor_id' => ['nullable', 'exists:instructors,id'],
            'session_date' => ['required', 'date'],
            'start_time' => ['nullable', 'string', 'max:20'],
            'end_time' => ['nullable', 'string', 'max:20'],
            'delivery_mode' => ['required', 'in:physical,online,hybrid'],
            'location' => ['nullable', 'string', 'max:255'],
            'meeting_link' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $session = ClassSession::create(array_merge($data, [
            'batch_id' => $batch->id,
            'status' => 'scheduled',
        ]));

        AuditLog::record('class_session.created', $session, ['batch_id' => $batch->id, 'date' => $data['session_date']]);

        return back()->with('status', "Class session '{$session->title}' scheduled.");
    }

    public function updateSessionStatus(Request $request, ClassSession $classSession): RedirectResponse
    {
        Gate::authorize('update', $classSession->batch);

        $data = $request->validate([
            'status' => ['required', 'in:scheduled,completed,cancelled,rescheduled'],
            'rescheduled_to' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $classSession->update($data);
        AuditLog::record('class_session.status_updated', $classSession, ['status' => $data['status']]);

        return back()->with('status', "Class session marked as {$data['status']}.");
    }

    public function markSessionAttendance(Request $request, Batch $batch): RedirectResponse
    {
        Gate::authorize('update', $batch);

        $data = $request->validate([
            'session_date' => ['required', 'date'],
            'class_session_id' => ['nullable', 'exists:class_sessions,id'],
            'statuses' => ['required', 'array'],
        ]);

        foreach ($data['statuses'] as $userId => $status) {
            if (in_array($status, ['present', 'absent', 'late', 'excused'], true)) {
                Attendance::updateOrCreate(
                    ['batch_id' => $batch->id, 'user_id' => (int) $userId, 'session_date' => $data['session_date']],
                    [
                        'class_session_id' => $data['class_session_id'] ?? null,
                        'status' => $status,
                    ]
                );
            }
        }

        AuditLog::record('batch.attendance_marked', $batch, ['session_date' => $data['session_date']]);

        return back()->with('status', 'Attendance saved.');
    }
}
