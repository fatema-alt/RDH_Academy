<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Refund;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminRbacUpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_existing_staff_roles_and_student_block_work_as_expected(): void
    {
        $superAdmin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $courseManager = User::where('email', 'manager@rdhacademy.com')->firstOrFail();
        $supportStaff = User::where('email', 'support@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();

        $this->actingAs($superAdmin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.roles.index'))->assertOk();

        $this->actingAs($courseManager)->get(route('admin.courses.index'))->assertOk();
        $this->actingAs($courseManager)->get(route('admin.roles.index'))->assertForbidden();

        $this->actingAs($supportStaff)->get(route('admin.students.index'))->assertOk();
        $this->actingAs($supportStaff)->get(route('admin.tickets.index'))->assertOk();
        $this->actingAs($supportStaff)->get(route('admin.courses.index'))->assertForbidden();

        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.orders.index'))->assertForbidden();
    }

    public function test_trainer_is_scoped_to_assigned_courses_batches_and_students(): void
    {
        $instructorUser = User::where('email', 'instructor@rdhacademy.com')->firstOrFail();

        // Create another instructor & course not assigned to $instructorUser
        $otherUser = User::create([
            'name' => 'Other Trainer',
            'email' => 'other-trainer@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $otherInstructor = Instructor::create([
            'user_id' => $otherUser->id,
            'name' => 'Other Trainer',
            'slug' => 'other-trainer',
            'is_active' => true,
        ]);

        $assignedInstructor = Instructor::first() ?? Instructor::create([
            'user_id' => $instructorUser->id,
            'name' => $instructorUser->name,
            'slug' => 'habiba-trainer',
            'is_active' => true,
        ]);
        $assignedInstructor->update(['user_id' => $instructorUser->id]);

        $courses = Course::take(2)->get();
        $assignedCourse = $courses[0];
        $unassignedCourse = $courses[1];

        $assignedCourse->update(['instructor_id' => $assignedInstructor->id]);
        $unassignedCourse->update(['instructor_id' => $otherInstructor->id]);

        $unassignedBatch = Batch::create([
            'course_id' => $unassignedCourse->id,
            'name' => 'Unassigned Batch',
            'seat_limit' => 20,
            'status' => 'upcoming',
        ]);

        // Trainer can view/edit assigned course, but gets 403 on unassigned course and batch
        $this->actingAs($instructorUser)->get(route('admin.courses.edit', $assignedCourse))->assertOk();
        $this->actingAs($instructorUser)->get(route('admin.courses.edit', $unassignedCourse))->assertForbidden();
        $this->actingAs($instructorUser)->post(route('admin.batches.attendance', $unassignedBatch), [
            'session_date' => now()->toDateString(),
            'statuses' => [],
        ])->assertForbidden();

        // Enroll student only in unassigned course; trainer must not see that student
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $unassignedCourse->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $trainerRole = Role::where('slug', 'trainer')->firstOrFail();
        $instructorUser->roles()->sync([$trainerRole->id]);

        $this->actingAs($instructorUser)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertDontSee($student->email);
    }

    public function test_custom_staff_role_creation_self_escalation_guard_and_audit_logging(): void
    {
        $superAdmin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $dashPerm = Permission::where('slug', 'admin.dashboard')->firstOrFail();
        $couponPerm = Permission::where('slug', 'coupons.manage')->firstOrFail();
        $rolesManagePerm = Permission::where('slug', 'security.roles.manage')->firstOrFail();

        // Super admin creates custom staff role
        $this->actingAs($superAdmin)->post(route('admin.roles.store'), [
            'name' => 'Promo Coordinator',
            'description' => 'Handles coupons only',
            'is_staff' => '1',
            'permissions' => [$dashPerm->id, $couponPerm->id],
        ])->assertRedirect();

        $customRole = Role::where('slug', 'promo-coordinator')->firstOrFail();
        $this->assertTrue($customRole->is_staff);
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.created']);

        // Assign custom role to a new user -> User::isStaff() recognizes it dynamically
        $promoUser = User::create([
            'name' => 'Promo User',
            'email' => 'promo@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $this->actingAs($superAdmin)->post(route('admin.roles.assign', $promoUser), [
            'role_id' => $customRole->id,
        ])->assertRedirect();

        $this->assertTrue($promoUser->fresh()->isStaff());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.role_assigned']);

        $this->actingAs($promoUser)->get(route('admin.coupons.index'))->assertOk();
        $this->actingAs($promoUser)->get(route('admin.orders.index'))->assertForbidden();

        // Prevent self-escalation: HR manager cannot assign role to self or assign super-admin
        $hrUser = User::create([
            'name' => 'HR Manager',
            'email' => 'hr@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $hrRole = Role::where('slug', 'hr-staff-manager')->firstOrFail();
        $hrUser->roles()->sync([$hrRole->id]);

        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();

        $this->actingAs($hrUser)->post(route('admin.roles.assign', $hrUser), [
            'role_id' => $superAdminRole->id,
        ])->assertForbidden();

        $this->actingAs($hrUser)->post(route('admin.roles.assign', $promoUser), [
            'role_id' => $superAdminRole->id,
        ])->assertForbidden();

        // HR user cannot grant permissions they do not hold
        $this->actingAs($hrUser)->post(route('admin.roles.store'), [
            'name' => 'Escalated Role',
            'is_staff' => '1',
            'permissions' => [$rolesManagePerm->id, $couponPerm->id],
        ])->assertForbidden();
    }

    public function test_refund_initiation_and_approval_are_separated(): void
    {
        $supportStaff = User::where('email', 'support@rdhacademy.com')->firstOrFail();
        $accountant = User::create([
            'name' => 'Academy Accountant',
            'email' => 'accountant@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $accountant->roles()->sync([Role::where('slug', 'accountant')->firstOrFail()->id]);

        // Give support-executive (initiate-only, no orders.manage) for strict separation test
        $supportExec = User::create([
            'name' => 'Support Exec',
            'email' => 'exec@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $supportExecRole = Role::where('slug', 'support-executive')->firstOrFail();
        $initiatePerm = Permission::where('slug', 'payments.refund.initiate')->firstOrFail();
        $supportExecRole->permissions()->syncWithoutDetaching([$initiatePerm->id]);
        $supportExec->roles()->sync([$supportExecRole->id]);

        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::firstOrFail();
        $order = Order::create([
            'order_number' => 'RDH-REF-1001',
            'user_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => '01711112222',
            'subtotal' => 1000,
            'discount_amount' => 0,
            'total_amount' => 1000,
            'status' => 'paid',
            'payment_method' => 'eps',
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $student->id,
            'gateway' => 'eps',
            'transaction_reference' => 'TRX-REF-1001',
            'idempotency_key' => 'idem-ref-1001',
            'amount' => 1000,
            'currency' => 'BDT',
            'status' => 'paid',
        ]);
        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'order_id' => $order->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        // Support exec can initiate refund, but CANNOT approve it (403)
        $this->actingAs($supportExec)->post(route('admin.payments.refund.initiate', $payment), [
            'amount' => 1000,
            'reason' => 'Student requested cancellation',
        ])->assertRedirect();

        $refund = Refund::where('payment_id', $payment->id)->firstOrFail();
        $this->assertSame('pending_approval', $refund->status);
        $this->assertSame('active', $enrollment->fresh()->status);

        $this->actingAs($supportExec)->post(route('admin.refunds.approve', $refund))->assertForbidden();

        // Accountant approves refund -> processed & enrollment revoked
        $this->actingAs($accountant)->post(route('admin.refunds.approve', $refund))->assertRedirect();

        $this->assertSame('processed', $refund->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('revoked', $enrollment->fresh()->status);
    }
}
