<?php

namespace Tests\Feature;

use App\Models\AccessToken;
use App\Models\ActivePlaybackSession;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Enrollment;
use App\Models\IpChangeLog;
use App\Models\Lesson;
use App\Models\RegisteredDevice;
use App\Models\User;
use App\Services\DeviceSecurityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DeviceSecurityAndIpPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected User $student;
    protected User $admin;
    protected Course $course;
    protected Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $this->admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $this->course = Course::where('slug', 'online-beautification-course')->firstOrFail();

        $mod = CourseModule::create(['course_id' => $this->course->id, 'title' => 'Security Test Module', 'sort_order' => 1]);
        $this->lesson = Lesson::create([
            'course_id' => $this->course->id,
            'course_module_id' => $mod->id,
            'title' => 'Protected Security Lesson',
            'slug' => 'protected-security-lesson',
            'video_provider' => 'local_private',
            'video_path' => 'videos/sample-lesson.mp4',
            'duration_seconds' => 600,
            'is_preview' => false,
            'sort_order' => 1,
        ]);

        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
    }

    protected function registerDeviceCookie(User $user, string $ip = '103.10.10.1'): array
    {
        $rawToken = Str::random(64);
        $device = RegisteredDevice::create([
            'user_id' => $user->id,
            'device_token_hash' => hash('sha256', $rawToken),
            'device_name' => 'Chrome on Windows',
            'last_ip' => $ip,
            'registered_at' => now(),
            'last_active_at' => now(),
            'is_active' => true,
        ]);
        return [$rawToken, $device];
    }

    public function test_scenarios_1_to_5_and_11_12_13_ip_changes_and_vpn_and_shared_wifi_never_block(): void
    {
        [$rawToken, $device] = $this->registerDeviceCookie($this->student, '103.10.10.1');

        // 1-4 & 12: Switch Wi-Fi -> Mobile Data -> Dynamic ISP IP -> Travel IP -> VPN IP
        foreach (['119.30.40.5', '182.160.99.12', '45.115.22.8', '185.220.101.4'] as $newIp) {
            $this->actingAs($this->student)
                ->withCookie(DeviceSecurityService::COOKIE_NAME, $rawToken)
                ->withServerVariables(['REMOTE_ADDR' => $newIp])
                ->get(route('learn.player', [$this->course->slug, $this->lesson->slug]))
                ->assertOk()
                ->assertSee($this->lesson->title);
        }

        // Soft IP change logs were recorded without blocking
        $this->assertGreaterThanOrEqual(4, IpChangeLog::where('user_id', $this->student->id)->count());

        // 5: Existing registered device logs in with a different IP -> NO OTP required
        $this->post(route('logout'));
        $this->withCookie(DeviceSecurityService::COOKIE_NAME, $rawToken)
            ->withServerVariables(['REMOTE_ADDR' => '202.4.96.10'])
            ->post(route('login.submit'), [
                'email' => $this->student->email,
                'password' => 'password',
            ])->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($this->student);

        // 11: IP changes while video is playing (stream + heartbeat succeed with new IP)
        $token = AccessToken::where('user_id', $this->student->id)->latest()->firstOrFail();
        $this->withServerVariables(['REMOTE_ADDR' => '37.120.200.50'])
            ->get(route('learn.stream', ['lesson' => $this->lesson->id, 'token' => $token->token]))
            ->assertOk();

        $playbackSession = ActivePlaybackSession::where('user_id', $this->student->id)->latest()->firstOrFail();
        $this->actingAs($this->student)
            ->withCookie(DeviceSecurityService::COOKIE_NAME, $rawToken)
            ->withServerVariables(['REMOTE_ADDR' => '37.120.200.51'])
            ->postJson(route('learn.session.heartbeat', $playbackSession))
            ->assertOk()
            ->assertJson(['active' => true]);

        // 13: Shared public Wi-Fi (another student uses the exact same IP)
        $otherStudent = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
        Enrollment::create(['user_id' => $otherStudent->id, 'course_id' => $this->course->id, 'status' => 'active', 'enrolled_at' => now()]);
        [$otherRaw] = $this->registerDeviceCookie($otherStudent, '37.120.200.51');
        $this->actingAs($otherStudent)
            ->withCookie(DeviceSecurityService::COOKIE_NAME, $otherRaw)
            ->withServerVariables(['REMOTE_ADDR' => '37.120.200.51'])
            ->get(route('learn.player', [$this->course->slug, $this->lesson->slug]))
            ->assertOk();
    }

    public function test_scenarios_6_and_7_new_device_email_otp_and_device_limit_enforcement(): void
    {
        // 6: Student logs in from an unregistered device -> Email OTP required
        $res = $this->post(route('login.submit'), [
            'email' => $this->student->email,
            'password' => 'password',
        ]);
        $res->assertRedirect(route('device.verify.show'));
        $this->assertGuest();

        $otp = session('demo_device_otp');
        $this->assertNotEmpty($otp);

        // Verify OTP registers device 1 and logs student in
        $this->post(route('device.verify.submit'), ['otp' => $otp])
            ->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($this->student);
        $this->assertEquals(1, RegisteredDevice::where('user_id', $this->student->id)->where('is_active', true)->count());

        // Register device 2 so max limit (2) is reached
        $this->registerDeviceCookie($this->student, '103.10.10.2');
        $this->assertEquals(2, RegisteredDevice::where('user_id', $this->student->id)->where('is_active', true)->count());

        // 7: Attempt login on a 3rd unregistered device -> OTP verified, limit reached prompt shown
        $this->post(route('logout'));
        $this->post(route('login.submit'), [
            'email' => $this->student->email,
            'password' => 'password',
        ])->assertRedirect(route('device.verify.show'));

        $otp3 = session('demo_device_otp');
        $this->post(route('device.verify.submit'), ['otp' => $otp3])
            ->assertSessionHasErrors('otp');
        $this->assertGuest();

        // Student removes an existing device during verification to register the new one
        $devToRemove = RegisteredDevice::where('user_id', $this->student->id)->firstOrFail();
        $this->delete(route('device.verify.remove', $devToRemove))
            ->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($this->student);
        $this->assertEquals(2, RegisteredDevice::where('user_id', $this->student->id)->where('is_active', true)->count());
    }

    public function test_scenarios_8_9_10_14_15_concurrent_playback_manual_end_abandoned_and_admin_revoke(): void
    {
        [$raw1, $dev1] = $this->registerDeviceCookie($this->student, '10.0.0.1');
        [$raw2, $dev2] = $this->registerDeviceCookie($this->student, '10.0.0.2');

        // Start playback on Device 1
        $this->actingAs($this->student)
            ->withCookie(DeviceSecurityService::COOKIE_NAME, $raw1)
            ->get(route('learn.player', [$this->course->slug, $this->lesson->slug]))
            ->assertOk()
            ->assertSee($this->lesson->title);

        // 8: Start playback on Device 2 -> shows clear conflict notice + option to end previous
        $this->actingAs($this->student)
            ->withCookie(DeviceSecurityService::COOKIE_NAME, $raw2)
            ->get(route('learn.player', [$this->course->slug, $this->lesson->slug]))
            ->assertOk()
            ->assertSee('অন্য একটি প্লেব্যাক সেশন চালু আছে')
            ->assertSee('পূর্বের সেশন বন্ধ করুন ও এখানে চালান');

        // Takeover ends Device 1 session and starts playback on Device 2
        $this->actingAs($this->student)
            ->withCookie(DeviceSecurityService::COOKIE_NAME, $raw2)
            ->get(route('learn.player', [$this->course->slug, $this->lesson->slug, 'takeover' => 1]))
            ->assertOk()
            ->assertDontSee('অন্য একটি প্লেব্যাক সেশন চালু আছে');

        $this->assertNotNull($dev1->playbackSessions()->first()->ended_at);

        // 9: Student manually ends active playback session from dashboard/devices
        $activeSession = ActivePlaybackSession::where('user_id', $this->student->id)->whereNull('ended_at')->firstOrFail();
        $this->actingAs($this->student)
            ->post(route('student.playback.end', $activeSession))
            ->assertRedirect();
        $this->assertEquals('manual', $activeSession->fresh()->end_reason);

        // 10 & 14: Abandoned/expired playback session is cleaned up automatically when returning
        $abandoned = ActivePlaybackSession::create([
            'user_id' => $this->student->id,
            'lesson_id' => $this->lesson->id,
            'registered_device_id' => $dev2->id,
            'session_token' => Str::random(40),
            'ip_address' => '10.0.0.2',
            'started_at' => now()->subHours(2),
            'last_heartbeat_at' => now()->subHours(2),
            'expires_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($this->student)
            ->withCookie(DeviceSecurityService::COOKIE_NAME, $raw1)
            ->get(route('learn.player', [$this->course->slug, $this->lesson->slug]))
            ->assertOk()
            ->assertDontSee('Another Playback Session Is Active');
        $this->assertEquals('expired', $abandoned->fresh()->end_reason);

        // 15: Admin revokes a registered device -> device is deactivated & audit logged
        $this->actingAs($this->admin)
            ->post(route('admin.devices.revoke', $dev1))
            ->assertRedirect();
        $this->assertFalse($dev1->fresh()->is_active);
        $this->assertNotNull($dev1->fresh()->revoked_at);
        $this->assertTrue(AuditLog::where('action', 'device.admin_revoked')->exists());
    }
}
