<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminPeopleController extends Controller
{
    public function showStudent(User $user): View
    {
        if (auth()->user()->isScopedTrainer()) {
            $courseIds = auth()->user()->assignedCourseIds() ?: [-1];
            $hasAccess = $user->enrollments()->whereIn('course_id', $courseIds)->exists();
            abort_unless($hasAccess, 403, 'Trainers can only view students enrolled in their assigned courses.');
        }

        $user->load([
            'roles',
            'enrollments.course',
            'enrollments.batch',
            'enrollments.variant',
            'certificates.course',
            'attendances.batch',
            'assignmentSubmissions.assignment',
            'examAttempts.examination',
            'practicalAssessments.course',
            'supportTickets.course',
            'registeredDevices',
            'kitDistributions.material',
        ]);

        $canViewPayments = auth()->user()->hasAnyPermission('payments.view|orders.manage');
        $orders = $canViewPayments
            ? $user->orders()->with('payments')->latest()->get()
            : collect();

        $courses = Course::orderBy('title')->get();
        $batches = Batch::orderBy('name')->get();

        return view('admin.students.show', compact('user', 'orders', 'canViewPayments', 'courses', 'batches'));
    }

    public function updateStudentNotes(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:3000'],
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
        ]);

        $user->update($data);
        AuditLog::record('student.profile_updated', $user, ['updated_fields' => array_keys($data)], auth()->id(), $request);

        return back()->with('status', 'Student profile & administrative notes saved.');
    }

    public function grantEnrollment(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'batch_id' => ['nullable', 'exists:batches,id'],
            'expires_at' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($user, $data, $request) {
            $enrollment = Enrollment::updateOrCreate(
                ['user_id' => $user->id, 'course_id' => $data['course_id']],
                [
                    'batch_id' => $data['batch_id'] ?? null,
                    'status' => 'active',
                    'enrolled_at' => now(),
                    'expires_at' => $data['expires_at'] ?? null,
                    'revoked_reason' => null,
                ]
            );

            AuditLog::record('enrollment.granted_by_admin', $enrollment, [
                'user_id' => $user->id,
                'course_id' => $data['course_id'],
            ], auth()->id(), $request);
        });

        return back()->with('status', 'Course enrollment granted.');
    }

    public function trainers(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $query = Instructor::with([
            'user',
            'courses',
            'batches.classSessions',
            'practicalAssessments',
        ])->orderBy('sort_order')->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $trainers = $query->paginate(15)->withQueryString();
        $staffUsers = User::whereHas('roles', fn ($q) => $q->where('is_staff', true))->orderBy('name')->get();

        return view('admin.trainers.index', compact('trainers', 'staffUsers', 'search'));
    }

    public function storeTrainer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'title' => ['nullable', 'string', 'max:150'],
            'qualifications' => ['nullable', 'string', 'max:1000'],
            'specializations_text' => ['nullable', 'string', 'max:500'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'experience_years' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $specs = !empty($data['specializations_text'])
            ? array_values(array_filter(array_map('trim', explode(',', $data['specializations_text']))))
            : [];

        $trainer = Instructor::create([
            'user_id' => $data['user_id'] ?? null,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'title' => $data['title'] ?? null,
            'qualifications' => $data['qualifications'] ?? null,
            'specializations' => $specs,
            'bio' => $data['bio'] ?? null,
            'experience_years' => $data['experience_years'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('trainer.created', $trainer, ['name' => $trainer->name], auth()->id(), $request);

        return back()->with('status', "Trainer profile '{$trainer->name}' created.");
    }

    public function staff(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $query = User::with(['roles'])
            ->whereHas('roles', fn ($q) => $q->where('is_staff', true))
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            });
        }

        $staffMembers = $query->paginate(20)->withQueryString();
        $roles = Role::where('is_staff', true)->orderBy('id')->get();
        $roleLogs = AuditLog::with('user')
            ->whereIn('action', ['user.role_assigned', 'role.created', 'role.updated', 'role.deleted'])
            ->latest()
            ->take(20)
            ->get();

        return view('admin.staff.index', compact('staffMembers', 'roles', 'roleLogs', 'search'));
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $role = Role::findOrFail($data['role_id']);
        abort_if($role->slug === 'super-admin' && !auth()->user()->hasRole('super-admin'), 403, 'Only Super Admin can create a Super Admin account.');

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'password' => Hash::make($data['password']),
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $user->roles()->sync([$role->id]);

        AuditLog::record('staff.created', $user, ['role' => $role->slug, 'job_title' => $user->job_title], auth()->id(), $request);

        return back()->with('status', "Staff account '{$user->name}' created with role {$role->name}.");
    }
}
