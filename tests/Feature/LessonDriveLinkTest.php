<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LessonDriveLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_attach_google_drive_link_to_lesson_and_enrolled_student_can_open_it(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();

        $module = CourseModule::create(['course_id' => $course->id, 'title' => 'Product Kit', 'sort_order' => 1]);
        $lesson = Lesson::create([
            'course_id' => $course->id,
            'course_module_id' => $module->id,
            'title' => 'Product List Lesson',
            'slug' => 'product-list-lesson',
            'video_provider' => 'youtube',
            'video_path' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'duration_seconds' => 300,
            'sort_order' => 1,
        ]);

        $driveUrl = 'https://drive.google.com/drive/folders/1AbCdEfGhIjKlMnOpQrStUvWxYz';

        $this->actingAs($admin)->post(route('admin.lessons.resources.store', $lesson), [
            'title' => 'Bridal Product List Images',
            'drive_url' => $driveUrl,
        ])->assertRedirect();

        $resource = LessonResource::where('lesson_id', $lesson->id)->firstOrFail();
        $this->assertSame('drive', $resource->file_type);
        $this->assertSame($driveUrl, $resource->file_path);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $this->actingAs($student)
            ->get(route('learn.player', [$course->slug, $lesson->slug]))
            ->assertOk()
            ->assertSee('Bridal Product List Images (DRIVE)')
            ->assertSee('ড্রাইভ / লিংক খুলুন');

        $this->actingAs($student)
            ->get(route('learn.resource.download', $resource))
            ->assertRedirect($driveUrl);
    }

    public function test_admin_can_set_overall_course_drive_link_and_enrolled_student_sees_it(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();

        $module = CourseModule::create(['course_id' => $course->id, 'title' => 'Intro', 'sort_order' => 1]);
        $lesson = Lesson::create([
            'course_id' => $course->id,
            'course_module_id' => $module->id,
            'title' => 'Lesson 1',
            'slug' => 'lesson-1-drive',
            'video_provider' => 'youtube',
            'video_path' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'duration_seconds' => 300,
            'sort_order' => 1,
        ]);

        $courseDriveUrl = 'https://drive.google.com/drive/folders/OverallCourseFolder123';

        $this->actingAs($admin)->post(route('admin.courses.drive-link.update', $course), [
            'drive_link_title' => 'Full Course Product List',
            'drive_link' => $courseDriveUrl,
        ])->assertRedirect();

        // Non-enrolled student cannot access and does not see the link on the course details page
        $this->actingAs($student)
            ->get(route('courses.show', $course->slug))
            ->assertOk()
            ->assertDontSee('Full Course Product List')
            ->assertDontSee(route('learn.course.drive', $course->slug));

        $this->actingAs($student)
            ->get(route('learn.course.drive', $course->slug))
            ->assertForbidden();

        // Enrolled student sees it on Course Details, My Courses, and Lesson Player and can open it
        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $this->actingAs($student)
            ->get(route('courses.show', $course->slug))
            ->assertOk()
            ->assertSee('Full Course Product List')
            ->assertSee(route('learn.course.drive', $course->slug));

        $this->actingAs($student)
            ->get(route('student.courses'))
            ->assertOk()
            ->assertSee('Full Course Product List');

        $this->actingAs($student)
            ->get(route('learn.player', [$course->slug, $lesson->slug]))
            ->assertOk()
            ->assertSee('Full Course Product List')
            ->assertSee('গুগল ড্রাইভ খুলুন');

        $this->actingAs($student)
            ->get(route('learn.course.drive', $course->slug))
            ->assertRedirect($courseDriveUrl);
    }
}
