<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationSoundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_upload_toggle_and_remove_notification_sound_in_store_settings(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $file = UploadedFile::fake()->create('alert-chime.mp3', 128, 'audio/mpeg');

        $this->actingAs($admin)
            ->post(route('admin.content.settings.update'), [
                'notification_sound_enabled' => '1',
                'notification_sound_file' => $file,
            ])
            ->assertRedirect();

        $savedPath = Setting::getValue('notification_sound_path');
        $this->assertNotNull($savedPath);
        $this->assertStringStartsWith('sounds/', $savedPath);
        $this->assertSame('alert-chime.mp3', Setting::getValue('notification_sound_name'));
        $this->assertSame('1', Setting::getValue('notification_sound_enabled'));
        Storage::disk('public')->assertExists($savedPath);

        $contentPage = $this->actingAs($admin)->get(route('admin.content.index'));
        $contentPage->assertOk();
        $contentPage->assertSee('Notification Sound');
        $contentPage->assertSee('alert-chime.mp3');

        $this->actingAs($admin)
            ->post(route('admin.content.settings.update'), [
                'notification_sound_enabled' => '0',
                'remove_notification_sound' => '1',
            ])
            ->assertRedirect();

        Storage::disk('public')->assertMissing($savedPath);
        $this->assertNull(Setting::getValue('notification_sound_path'));
        $this->assertNull(Setting::getValue('notification_sound_name'));
        $this->assertSame('0', Setting::getValue('notification_sound_enabled'));
    }

    public function test_invalid_notification_sound_file_is_rejected(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $badFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');

        $this->actingAs($admin)
            ->post(route('admin.content.settings.update'), [
                'notification_sound_file' => $badFile,
            ])
            ->assertSessionHasErrors('notification_sound_file');
    }

    public function test_admin_and_student_notification_polling_endpoints_return_latest_notification(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();

        $adminNotif = UserNotification::notifyUser($admin->id, 'New Order', 'Order #1001 received.');
        $studentNotif = UserNotification::notifyUser($student->id, 'Course Unlocked', 'Welcome to RDH Academy.');

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.poll'))
            ->assertOk()
            ->assertJson([
                'unread_count' => 1,
                'latest_id' => $adminNotif->id,
                'latest_title' => 'New Order',
            ]);

        $this->actingAs($student)
            ->getJson(route('student.notifications.poll'))
            ->assertOk()
            ->assertJson([
                'unread_count' => 1,
                'alerts_count' => 1,
                'latest_id' => $studentNotif->id,
                'latest_title' => 'Course Unlocked',
            ]);
    }
}
