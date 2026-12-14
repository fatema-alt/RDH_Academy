<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DeviceSecurityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.submit'), [
                'email' => $student->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $res = $this->post(route('login.submit'), [
            'email' => $student->email,
            'password' => 'password',
        ]);

        $res->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_wildcard_input_cannot_match_arbitrary_users(): void
    {
        $this->post(route('login.submit'), [
            'email' => '%',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_protocol_relative_open_redirect_is_blocked(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $res = $this->post(route('login.submit'), [
            'email' => $admin->email,
            'password' => 'password',
            'redirect_to' => '//evil.com/phish',
        ]);

        $res->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_device_otp_email_view_renders_with_otp(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();

        $html = view('emails.device-otp', [
            'user' => $student,
            'otp' => '654321',
            'ttlMinutes' => DeviceSecurityService::OTP_TTL_MINUTES,
        ])->render();

        $this->assertStringContainsString('654321', $html);
        $this->assertStringContainsString($student->name, $html);
    }
}
