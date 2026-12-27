<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Examination;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\TrainingMaterial;
use App\Models\TrainingRoom;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAcademicAndPeopleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_categories_subcategories_and_course_review_lifecycle(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Bridal Makeup',
            'is_active' => '1',
        ])->assertRedirect();

        $parent = Category::where('name', 'Bridal Makeup')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Airbrush Bridal',
            'parent_id' => $parent->id,
            'is_active' => '1',
        ])->assertRedirect();

        $child = Category::where('name', 'Airbrush Bridal')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);

        // Cannot delete parent while child exists
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $parent))
            ->assertSessionHasErrors('category');

        // Instructor (lacks courses.publish) cannot publish a new course, but can save as review
        $instructor = User::where('email', 'instructor@rdhacademy.com')->firstOrFail();
        $courseTypeId = Course::firstOrFail()->course_type_id;

        $this->actingAs($instructor)->post(route('admin.courses.store'), [
            'title' => 'Review Stage Course',
            'category_id' => $parent->id,
            'course_type_id' => $courseTypeId,
            'level' => 'Beginner',
            'regular_price' => 2500,
            'status' => 'review',
        ])->assertRedirect();

        $this->assertDatabaseHas('courses', ['title' => 'Review Stage Course', 'status' => 'review']);

        // A staff user with courses.create (but NOT courses.publish) gets 403 when trying to publish
        $authorRole = Role::create(['name' => 'Course Author', 'slug' => 'course-author', 'is_staff' => true]);
        $authorRole->permissions()->sync(
            Permission::whereIn('slug', ['admin.dashboard', 'courses.view', 'courses.create'])->pluck('id')
        );
        $author = User::create([
            'name' => 'Author',
            'email' => 'author@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $author->roles()->sync([$authorRole->id]);

        $this->actingAs($author)->post(route('admin.courses.store'), [
            'title' => 'Unauthorized Publish',
            'category_id' => $parent->id,
            'course_type_id' => $courseTypeId,
            'level' => 'Beginner',
            'regular_price' => 2500,
            'status' => 'published',
        ])->assertForbidden();
    }

    public function test_batches_class_sessions_attendance_and_assessments(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::firstOrFail();

        $this->actingAs($admin)->post(route('admin.batches.store'), [
            'course_id' => $course->id,
            'name' => 'Batch Alpha',
            'seat_limit' => 25,
            'status' => 'ongoing',
        ])->assertRedirect();

        $batch = Batch::where('name', 'Batch Alpha')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.batches.sessions.store', $batch), [
            'title' => 'Skin Prep Practical',
            'session_date' => now()->toDateString(),
            'delivery_mode' => 'physical',
            'location' => 'Mirpur Room 1',
        ])->assertRedirect();

        $session = ClassSession::where('batch_id', $batch->id)->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.class-sessions.status', $session), [
            'status' => 'rescheduled',
            'rescheduled_to' => now()->addDay()->toDateTimeString(),
        ])->assertRedirect();

        $this->assertSame('rescheduled', $session->fresh()->status);

        // Excused attendance
        $this->actingAs($admin)->post(route('admin.batches.session-attendance', $batch), [
            'session_date' => now()->toDateString(),
            'class_session_id' => $session->id,
            'statuses' => [$student->id => 'excused'],
        ])->assertRedirect();

        $this->assertDatabaseHas('attendance', [
            'batch_id' => $batch->id,
            'user_id' => $student->id,
            'status' => 'excused',
        ]);

        // Assignment + Submission + Grading
        $this->actingAs($admin)->post(route('admin.assessments.assignments.store'), [
            'course_id' => $course->id,
            'title' => 'Color Theory Worksheet',
            'max_marks' => 100,
            'status' => 'published',
        ])->assertRedirect();

        $assignment = Assignment::where('title', 'Color Theory Worksheet')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.assessments.assignments.submit', $assignment), [
            'user_id' => $student->id,
            'submission_text' => 'Completed shade matching chart.',
        ])->assertRedirect();

        $submission = $assignment->submissions()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.assessments.submissions.grade', $submission), [
            'marks' => 92,
            'feedback' => 'Great work!',
            'status' => 'graded',
        ])->assertRedirect();

        $this->assertEquals(92.0, (float) $submission->fresh()->marks);

        // Examination MCQ auto-scoring
        $this->actingAs($admin)->post(route('admin.assessments.exams.store'), [
            'course_id' => $course->id,
            'title' => 'Midterm Theory',
            'duration_minutes' => 30,
            'pass_marks' => 10,
            'total_marks' => 20,
            'is_published' => '1',
        ])->assertRedirect();

        $exam = Examination::where('title', 'Midterm Theory')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.assessments.exams.questions.store', $exam), [
            'type' => 'mcq',
            'question' => 'Best primer for oily skin?',
            'options_text' => "Matte\nDewy",
            'correct_answer' => 'Matte',
            'marks' => 10,
        ])->assertRedirect();

        $q = $exam->questions()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.assessments.exams.attempt', $exam), [
            'user_id' => $student->id,
            'answers' => [$q->id => 'Matte'],
        ])->assertRedirect();

        $this->assertDatabaseHas('exam_attempts', [
            'examination_id' => $exam->id,
            'user_id' => $student->id,
            'score' => 10,
            'passed' => true,
        ]);

        // Practical assessment
        $this->actingAs($admin)->post(route('admin.assessments.practicals.store'), [
            'course_id' => $course->id,
            'user_id' => $student->id,
            'title' => 'Bridal Eye Look',
            'total_marks' => 88,
            'max_marks' => 100,
            'completion_status' => 'competent',
            'trainer_feedback' => 'Clean blending',
        ])->assertRedirect();

        $this->assertDatabaseHas('practical_assessments', [
            'user_id' => $student->id,
            'completion_status' => 'competent',
        ]);
    }

    public function test_certificate_not_issued_merely_on_payment_and_facilities_decrement_inventory(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::has('lessons')->firstOrFail();

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        // Student has NOT completed lessons -> cannot issue certificate
        $this->actingAs($admin)->post(route('admin.certificates.issue', $enrollment))
            ->assertSessionHasErrors('certificate');
        $this->assertDatabaseCount('certificates', 0);

        // Training room, material, and kit distribution
        $this->actingAs($admin)->post(route('admin.facilities.rooms.store'), [
            'name' => 'Studio A',
            'code' => 'ST-A',
            'capacity' => 20,
            'status' => 'available',
        ])->assertRedirect();

        $room = TrainingRoom::where('code', 'ST-A')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.facilities.materials.store'), [
            'name' => 'Bridal Brush Kit',
            'category' => 'kit',
            'quantity_total' => 10,
            'unit' => 'pcs',
            'training_room_id' => $room->id,
        ])->assertRedirect();

        $material = TrainingMaterial::where('name', 'Bridal Brush Kit')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.facilities.distribute'), [
            'training_material_id' => $material->id,
            'user_id' => $student->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->assertSame(8, $material->fresh()->quantity_available);
    }

    public function test_people_profiles_student_360_trainer_and_staff_directory(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSee($student->email);

        $this->actingAs($admin)->put(route('admin.students.notes.update', $student), [
            'name' => $student->name,
            'admin_notes' => 'VIP scholarship student',
        ])->assertRedirect();

        $this->assertSame('VIP scholarship student', $student->fresh()->admin_notes);

        // Payment summary is hidden from a staff member without payments.view|orders.manage
        $coord = User::create([
            'name' => 'Coord',
            'email' => 'coord@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $coordRole = Role::where('slug', 'academic-coordinator')->firstOrFail();
        $coord->roles()->sync([$coordRole->id]);

        Order::create([
            'order_number' => 'RDH-SECRET-999',
            'user_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => '01700000000',
            'subtotal' => 5000,
            'discount_amount' => 0,
            'total_amount' => 5000,
            'status' => 'paid',
            'payment_method' => 'eps',
        ]);

        $this->actingAs($coord)->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertDontSee('RDH-SECRET-999');

        // Trainer & Staff creation
        $this->actingAs($admin)->post(route('admin.trainers.store'), [
            'name' => 'Nusrat Jahan',
            'title' => 'Senior Hair Stylist',
            'qualifications' => 'CIDESCO Certified',
            'specializations_text' => 'Bridal Hair, Keratin',
        ])->assertRedirect();

        $this->assertDatabaseHas('instructors', ['name' => 'Nusrat Jahan']);

        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'Sadia Rahman',
            'email' => 'sadia.staff@rdhacademy.com',
            'job_title' => 'Admissions Lead',
            'role_id' => Role::where('slug', 'admission-officer')->firstOrFail()->id,
            'password' => 'SecretPass123!',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'sadia.staff@rdhacademy.com', 'job_title' => 'Admissions Lead']);
    }
}
