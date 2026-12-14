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
            ->assertSee('Open Drive / Link');

        $this->actingAs($student)
            ->get(route('learn.resource.download', $resource))
            ->assertRedirect($driveUrl);
    }
}
