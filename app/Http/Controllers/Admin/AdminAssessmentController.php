<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Course;
use App\Models\ExamAttempt;
use App\Models\Examination;
use App\Models\ExamQuestion;
use App\Models\Instructor;
use App\Models\PracticalAssessment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminAssessmentController extends Controller
{
    public function index(): View
    {
        $scoped = auth()->user()->isScopedTrainer();
        $courseIds = $scoped ? (auth()->user()->assignedCourseIds() ?: [-1]) : null;

        $courses = Course::when($scoped, fn ($q) => $q->whereIn('id', $courseIds))->orderBy('title')->get();
        $batches = Batch::when($scoped, fn ($q) => $q->whereIn('course_id', $courseIds))->orderBy('name')->get();
        $instructors = Instructor::where('is_active', true)->orderBy('name')->get();
        $students = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))->orderBy('name')->get();

        $assignments = Assignment::with(['course', 'batch', 'submissions.user'])
            ->when($scoped, fn ($q) => $q->whereIn('course_id', $courseIds))
            ->latest()->paginate(10, ['*'], 'assign_page');

        $examinations = Examination::with(['course', 'questions', 'attempts.user'])
            ->when($scoped, fn ($q) => $q->whereIn('course_id', $courseIds))
            ->latest()->paginate(10, ['*'], 'exam_page');

        $practicals = PracticalAssessment::with(['course', 'batch', 'user', 'instructor'])
            ->when($scoped, fn ($q) => $q->whereIn('course_id', $courseIds))
            ->latest()->paginate(10, ['*'], 'practical_page');

        return view('admin.assessments.index', compact(
            'courses', 'batches', 'instructors', 'students', 'assignments', 'examinations', 'practicals'
        ));
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'batch_id' => ['nullable', 'exists:batches,id'],
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:3000'],
            'due_at' => ['nullable', 'date'],
            'max_marks' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:draft,published,closed'],
        ]);

        Gate::authorize('update', Course::findOrFail($data['course_id']));

        $assignment = Assignment::create(array_merge($data, ['created_by' => auth()->id()]));
        AuditLog::record('assignment.created', $assignment, ['title' => $assignment->title]);

        return back()->with('status', "Assignment '{$assignment->title}' created.");
    }

    public function submitAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'submission_text' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:10240'],
        ]);

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('assignments/submissions', 'local')
            : null;

        $submission = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'user_id' => $data['user_id']],
            [
                'submission_text' => $data['submission_text'] ?? null,
                'attachment_path' => $path,
                'submitted_at' => now(),
                'status' => 'submitted',
            ]
        );

        return back()->with('status', 'Assignment submission recorded.');
    }

    public function gradeSubmission(Request $request, AssignmentSubmission $submission): RedirectResponse
    {
        Gate::authorize('update', $submission->assignment->course);

        $data = $request->validate([
            'marks' => ['required', 'numeric', 'min:0', 'max:' . $submission->assignment->max_marks],
            'feedback' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:graded,resubmit_requested'],
        ]);

        $submission->update([
            'marks' => $data['marks'],
            'feedback' => $data['feedback'] ?? null,
            'status' => $data['status'],
            'graded_by' => auth()->id(),
            'graded_at' => now(),
        ]);

        AuditLog::record('assignment.graded', $submission, ['marks' => $data['marks']]);

        return back()->with('status', 'Submission graded.');
    }

    public function storeExamination(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'batch_id' => ['nullable', 'exists:batches,id'],
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:5'],
            'pass_marks' => ['required', 'numeric', 'min:0'],
            'total_marks' => ['required', 'numeric', 'min:1'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        Gate::authorize('update', Course::findOrFail($data['course_id']));

        $exam = Examination::create(array_merge($data, [
            'created_by' => auth()->id(),
            'is_published' => $request->boolean('is_published'),
        ]));

        AuditLog::record('examination.created', $exam, ['title' => $exam->title]);

        return back()->with('status', "Examination '{$exam->title}' created.");
    }

    public function storeExamQuestion(Request $request, Examination $examination): RedirectResponse
    {
        Gate::authorize('update', $examination->course);

        $data = $request->validate([
            'type' => ['required', 'in:mcq,written'],
            'question' => ['required', 'string', 'max:2000'],
            'options_text' => ['nullable', 'string', 'max:2000'],
            'correct_answer' => ['nullable', 'string', 'max:500'],
            'marks' => ['required', 'numeric', 'min:0.5'],
        ]);

        $options = $data['type'] === 'mcq' && !empty($data['options_text'])
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['options_text']))))
            : null;

        ExamQuestion::create([
            'examination_id' => $examination->id,
            'type' => $data['type'],
            'question' => $data['question'],
            'options' => $options,
            'correct_answer' => $data['correct_answer'] ?? null,
            'marks' => $data['marks'],
            'sort_order' => $examination->questions()->count() + 1,
        ]);

        return back()->with('status', 'Question added to examination.');
    }

    public function recordExamAttempt(Request $request, Examination $examination): RedirectResponse
    {
        Gate::authorize('update', $examination->course);

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'answers' => ['nullable', 'array'],
            'manual_score' => ['nullable', 'numeric', 'min:0', 'max:' . $examination->total_marks],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $answers = $data['answers'] ?? [];
        $autoScore = 0.0;
        $hasWritten = false;

        foreach ($examination->questions as $q) {
            if ($q->type === 'mcq') {
                $given = trim((string) ($answers[$q->id] ?? ''));
                if ($given !== '' && strcasecmp($given, trim((string) $q->correct_answer)) === 0) {
                    $autoScore += (float) $q->marks;
                }
            } else {
                $hasWritten = true;
            }
        }

        $manualScore = $data['manual_score'] ?? null;
        $finalScore = $manualScore !== null ? (float) $manualScore : $autoScore;
        $passed = $finalScore >= (float) $examination->pass_marks;

        $attempt = ExamAttempt::create([
            'examination_id' => $examination->id,
            'user_id' => $data['user_id'],
            'answers' => $answers,
            'score' => $finalScore,
            'passed' => $passed,
            'started_at' => now(),
            'submitted_at' => now(),
            'graded_by' => (!$hasWritten || $manualScore !== null) ? auth()->id() : null,
            'graded_at' => (!$hasWritten || $manualScore !== null) ? now() : null,
            'feedback' => $data['feedback'] ?? null,
            'status' => (!$hasWritten || $manualScore !== null) ? 'graded' : 'submitted',
        ]);

        AuditLog::record('examination.attempt_recorded', $attempt, ['score' => $finalScore, 'passed' => $passed]);

        return back()->with('status', "Exam attempt recorded (Score: {$finalScore}).");
    }

    public function storePractical(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'batch_id' => ['nullable', 'exists:batches,id'],
            'user_id' => ['required', 'exists:users,id'],
            'instructor_id' => ['nullable', 'exists:instructors,id'],
            'title' => ['required', 'string', 'max:190'],
            'criteria_text' => ['nullable', 'string', 'max:2000'],
            'total_marks' => ['required', 'numeric', 'min:0'],
            'max_marks' => ['required', 'numeric', 'min:1'],
            'completion_status' => ['required', 'in:pending,competent,needs_improvement'],
            'trainer_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        Gate::authorize('update', Course::findOrFail($data['course_id']));

        $criteria = [];
        if (!empty($data['criteria_text'])) {
            foreach (preg_split('/\r\n|\r|\n/', $data['criteria_text']) as $line) {
                $parts = array_map('trim', explode(':', $line, 2));
                if (!empty($parts[0])) {
                    $criteria[$parts[0]] = $parts[1] ?? '';
                }
            }
        }

        $practical = PracticalAssessment::create([
            'course_id' => $data['course_id'],
            'batch_id' => $data['batch_id'] ?? null,
            'user_id' => $data['user_id'],
            'instructor_id' => $data['instructor_id'] ?? null,
            'title' => $data['title'],
            'criteria_scores' => $criteria,
            'total_marks' => $data['total_marks'],
            'max_marks' => $data['max_marks'],
            'completion_status' => $data['completion_status'],
            'trainer_feedback' => $data['trainer_feedback'] ?? null,
            'assessed_at' => now(),
        ]);

        AuditLog::record('practical_assessment.recorded', $practical, ['status' => $practical->completion_status]);

        return back()->with('status', 'Practical assessment saved.');
    }
}
