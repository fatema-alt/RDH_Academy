<?php

namespace Tests\Feature;

use App\Models\AccessToken;
use App\Models\AuditLog;
use App\Models\Cart;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\DeviceSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentVerificationService;
use App\Services\SessionSecurityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class RdhAcademySpecificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $course = Course::where('slug', 'online-beautification-course')->first();
        if ($course && $course->modules()->count() === 0) {
            $mod = \App\Models\CourseModule::create(['course_id' => $course->id, 'title' => 'Test Module', 'sort_order' => 1]);
            Lesson::create([
                'course_id' => $course->id,
                'course_module_id' => $mod->id,
                'title' => 'Test Paid Lesson',
                'slug' => 'test-paid-lesson',
                'video_provider' => 'local_private',
                'video_path' => 'videos/sample-lesson.mp4',
                'duration_seconds' => 300,
                'is_preview' => false,
                'sort_order' => 1,
            ]);
        }
    }

    public function test_public_website_pages_render_successfully(): void
    {
        $course = Course::published()->firstOrFail();

        $this->get(route('home'))->assertOk()->assertSee('RDH Academy');
        $this->get(route('about'))->assertOk()->assertSee('Habiba Akter');
        $this->get(route('courses.index'))->assertOk()->assertSee($course->title);
        $this->get(route('courses.show', $course->slug))->assertOk()->assertSee($course->title);
        $this->get(route('blog.index'))->assertOk();
        $this->get(route('contact'))->assertOk();
        $this->get(route('certificates.verify'))->assertOk();
    }

    public function test_paid_course_unlocks_only_after_verified_payment_and_callback_is_idempotent(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();
        $paidLesson = Lesson::where('course_id', $course->id)->where('is_preview', false)->firstOrFail();

        // Unenrolled student cannot open paid lesson player
        $this->actingAs($student)
            ->get(route('learn.player', [$course->slug, $paidLesson->slug]))
            ->assertForbidden();

        // Add to checkout directly and complete order
        $this->actingAs($student)->post(route('cart.add', $course))->assertRedirect(route('checkout.show'));
        $this->assertDatabaseHas('carts', ['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($student)->post(route('checkout.process'), [
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => $student->phone,
            'billing_address' => 'Banani, Dhaka',
            'payment_method' => 'bkash',
            'sender_number' => '01799887766',
            'transaction_reference' => 'TRX99887766',
            'terms_accepted' => '1',
        ])->assertRedirect(route('student.orders'));

        $payment = Payment::where('user_id', $student->id)->firstOrFail();
        $this->assertEquals('pending', $payment->status);
        $this->assertEquals('bkash', $payment->gateway);
        $this->assertEquals('01799887766', $payment->gateway_payload['sender_number']);
        $this->assertDatabaseMissing('enrollments', ['user_id' => $student->id, 'course_id' => $course->id]);

        // Student still cannot access lesson before admin verification
        $this->actingAs($student)
            ->get(route('learn.player', [$course->slug, $paidLesson->slug]))
            ->assertForbidden();

        // Admin verifies bKash payment in Admin Orders panel -> unlocks course
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee('TRX99887766');
        $this->actingAs($admin)->post(route('admin.payments.verify', $payment), [
            'status' => 'paid',
        ])->assertRedirect();

        // Repeated verification/callback must be idempotent (still 1 enrollment)
        $sig = hash_hmac('sha256', $payment->transaction_reference . '|' . $payment->amount . '|paid', config('app.key'));
        $this->actingAs($student)->post(route('payment.callback'), [
            'transaction_reference' => $payment->transaction_reference,
            'idempotency_key' => $payment->idempotency_key,
            'gateway_status' => 'paid',
            'signature' => $sig,
        ])->assertRedirect(route('student.courses'));

        $this->assertEquals(1, Enrollment::where('user_id', $student->id)->where('course_id', $course->id)->count());

        // Student can see the purchased course in My Courses & open protected lesson player
        $this->actingAs($student)->get(route('student.courses'))->assertOk()->assertSee($course->title);
        $this->actingAs($student)
            ->get(route('learn.player', [$course->slug, $paidLesson->slug]))
            ->assertOk()
            ->assertSee($student->maskedEmail());
    }

    public function test_playback_blocked_for_refunded_or_expired_or_other_student_token(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $otherStudent = User::factory()->create(['status' => 'active']);
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();
        $paidLesson = Lesson::where('course_id', $course->id)->where('is_preview', false)->firstOrFail();

        $order = Order::create([
            'order_number' => 'RDH-TEST-1001',
            'user_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => $student->phone,
            'subtotal' => 8500,
            'discount_amount' => 0,
            'total_amount' => 8500,
            'status' => 'pending',
            'payment_method' => 'gateway',
            'terms_accepted_at' => now(),
        ]);
        $order->items()->create([
            'course_id' => $course->id,
            'title' => $course->title,
            'price' => 8500,
            'quantity' => 1,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $student->id,
            'gateway' => 'rdh_gateway',
            'transaction_reference' => 'GW-TEST-1001',
            'idempotency_key' => 'idem-1001',
            'amount' => 8500,
            'currency' => 'BDT',
            'status' => 'pending',
        ]);

        $verifier = app(PaymentVerificationService::class);
        $verifier->verifyAndCompletePayment($payment, 'paid', [], $admin);

        // Other student cannot view invoice
        $this->actingAs($otherStudent)->get(route('student.invoice', $order))->assertForbidden();

        // Issue token, verify stream works, then test expired token fails
        $this->actingAs($student)->get(route('learn.player', [$course->slug, $paidLesson->slug]))->assertOk();
        $token = AccessToken::where('user_id', $student->id)->where('lesson_id', $paidLesson->id)->firstOrFail();
        $this->get(route('learn.stream', ['lesson' => $paidLesson->id, 'token' => $token->token]))->assertOk();

        $token->update(['expires_at' => now()->subMinute()]);
        $this->get(route('learn.stream', ['lesson' => $paidLesson->id, 'token' => $token->token]))->assertForbidden();

        // Refund revokes enrollment and blocks playback
        $verifier->refundPayment($payment->fresh(), 8500, 'Test refund', $admin);
        $this->actingAs($student)->get(route('learn.player', [$course->slug, $paidLesson->slug]))->assertForbidden();
    }

    public function test_role_permissions_and_audit_logging_are_enforced(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $support = User::where('email', 'support@rdhacademy.com')->firstOrFail();
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($support)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($support)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.roles.index'))->assertOk();

        $this->actingAs($admin)->post(route('admin.students.toggle', $student))->assertRedirect();
        $this->assertEquals('suspended', $student->fresh()->status);
        $this->assertTrue(AuditLog::where('action', 'student.status_changed')->exists());
    }

    public function test_concurrent_session_limit_and_certificate_issuance(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $sessionService = app(SessionSecurityService::class);

        // Register 3 sessions for a user with max_concurrent_sessions = 2
        $sids = [
            str_repeat('a', 40),
            str_repeat('b', 40),
            str_repeat('c', 40),
        ];
        foreach ($sids as $sid) {
            $req = Request::create('/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome']);
            $store = app('session.store');
            $store->setId($sid);
            $req->setLaravelSession($store);
            $sessionService->registerLoginSession($student, $req);
        }

        $this->assertEquals(2, DeviceSession::where('user_id', $student->id)->where('is_active', true)->count());
        $this->assertFalse(DeviceSession::where('session_id', $sids[0])->firstOrFail()->is_active);

        // Complete all lessons of course 1 -> certificate issued
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();
        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        foreach ($course->lessons as $lesson) {
            $this->actingAs($student)->postJson(route('learn.progress', $lesson), [
                'position_seconds' => 100,
                'completed' => true,
            ])->assertOk();
        }

        $cert = Certificate::where('user_id', $student->id)->where('course_id', $course->id)->first();
        $this->assertNotNull($cert);
        $this->get(route('certificates.verify', ['code' => $cert->certificate_code]))
            ->assertOk()
            ->assertSee($cert->certificate_code);
    }

    public function test_free_session_landing_page_auto_registers_enrolls_and_tracks(): void
    {
        $this->get(route('free-session.show', ['utm_source' => 'facebook', 'utm_campaign' => 'free_session_ads']))
            ->assertOk()
            ->assertSee('ফ্রি সেশনের সিট বুক করুন')
            ->assertSee('name="password"', false)
            ->assertSee('rdhTrackEvent');

        $response = $this->post(route('free-session.book'), [
            'full_name' => 'Ayesha Siddiqua',
            'mobile_number' => '01711223344',
            'whatsapp_number' => '01711223344',
        ]);

        $response->assertRedirect(route('free-session.confirmation'));
        $this->assertAuthenticated();

        $user = User::where('phone', '01711223344')->firstOrFail();
        $this->assertEquals('01711223344', $user->whatsapp);

        $freeCourse = Course::where('slug', 'free-beautification-career-session')->firstOrFail();
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $user->id,
            'course_id' => $freeCourse->id,
            'status' => 'active',
        ]);

        $tempPass = session('free_session_temp_password');
        $this->assertNotEmpty($tempPass);

        $this->actingAs($user)->get(route('free-session.confirmation'))
            ->assertOk()
            ->assertSee('CompleteRegistration')
            ->assertSee($freeCourse->title)
            ->assertSee($tempPass);

        // Sign out and sign back in using Mobile Number + Temporary Password
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post(route('login.submit'), [
            'email' => '01711223344',
            'password' => $tempPass,
        ])->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->actingAs($user)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee($freeCourse->title);
    }

    public function test_free_session_landing_page_supports_custom_password(): void
    {
        $response = $this->post(route('free-session.book'), [
            'full_name' => 'Nusrat Jahan',
            'mobile_number' => '01755667788',
            'whatsapp_number' => '01755667788',
            'password' => 'NusratPass2026!',
        ]);

        $response->assertRedirect(route('free-session.confirmation'));
        $this->assertNull(session('free_session_temp_password'));

        $user = User::where('phone', '01755667788')->firstOrFail();

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->post(route('login.submit'), [
            'email' => '01755667788',
            'password' => 'NusratPass2026!',
        ])->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_landing_page_builder_customizes_and_toggles_sections(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.landing-builder'))
            ->assertOk()
            ->assertSee('RDH Visual Builder');

        $sections = app(\App\Services\LandingPageBuilderService::class)->getSections();
        $sections[0]['heading'] = 'Custom Elementor Hero Title';
        $sections[1]['enabled'] = false; // Hide founder_intro

        $this->actingAs($admin)->post(route('admin.landing-builder.save'), [
            'sections_json' => json_encode($sections),
        ])->assertRedirect();

        $this->get(route('free-session.show'))
            ->assertOk()
            ->assertSee('Custom Elementor Hero Title')
            ->assertDontSee('With years of hands-on salon experience');
    }

    public function test_free_to_pro_upgrade_alert_shows_for_free_student_and_hides_after_paid_enrollment(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $freeCourse = Course::where('slug', 'free-beautification-career-session')->firstOrFail();
        $paidCourse = Course::where('slug', 'online-beautification-course')->firstOrFail();

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $freeCourse->id,
            'status' => 'active',
            'enrolled_at' => now()->subDays(2),
            'expires_at' => now()->addDays(28),
        ]);

        // Should show Pro Upgrade Alert on dashboard and courses
        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('প্রো আপগ্রেড অ্যালার্ট')
            ->assertSee('প্রো কোর্সে আপগ্রেড করুন');

        // Once student enrolls in a paid course, alert disappears
        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $paidCourse->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertDontSee('Pro Upgrade Alert');
    }

    public function test_admin_media_library_and_external_tutorial_link_lesson_upload(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('cover.png', $pngBytes);
        $this->actingAs($admin)->post(route('admin.media.store'), [
            'title' => 'Bridal Cover',
            'image' => $file,
        ])->assertRedirect();

        $media = \App\Models\Media::where('title', 'Bridal Cover')->firstOrFail();
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($media->file_path);

        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();
        $module = $course->modules()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.courses.lessons.store', [$course, $module]), [
            'title' => 'External Bunny Tutorial',
            'video_provider' => 'bunny',
            'video_url' => 'https://iframe.mediadelivery.net/embed/12345/abcde',
            'duration_seconds' => 450,
        ])->assertRedirect();

        $this->assertDatabaseHas('lessons', [
            'course_module_id' => $module->id,
            'title' => 'External Bunny Tutorial',
            'video_provider' => 'bunny',
            'video_path' => 'https://iframe.mediadelivery.net/embed/12345/abcde',
        ]);
    }

    public function test_manage_course_page_setup_updates_individual_course_details_page(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.courses.update', $course), [
            'title' => $course->title,
            'category_id' => $course->category_id,
            'course_type_id' => $course->course_type_id,
            'instructor_id' => $course->instructor_id,
            'regular_price' => $course->regular_price,
            'sale_price' => $course->sale_price,
            'level' => 'All Levels',
            'status' => 'published',
            'short_description' => 'Updated Individual Hero Summary',
            'description' => 'Updated Full Course Overview',
            'learning_outcomes_text' => "Outcome Alpha\nOutcome Beta",
            'target_audience_text' => "Audience One\nAudience Two",
            'faqs_text' => 'Custom FAQ Question? :: Custom FAQ Answer!',
            'page_config' => [
                'show_meta_bar' => '1',
                'show_what_you_get' => '1',
                'show_curriculum' => '1',
                'show_instructor' => '1',
                'show_faqs' => '1',
                'show_bottom_cta' => '1',
                'what_you_get_heading' => 'Custom Skills Heading',
                'cta_heading' => 'Custom CTA Banner',
            ],
        ])->assertRedirect();

        $this->get(route('courses.show', $course->slug))
            ->assertOk()
            ->assertSee('Updated Individual Hero Summary')
            ->assertSee('Outcome Alpha')
            ->assertSee('Audience One')
            ->assertSee('Custom FAQ Question?')
            ->assertSee('Custom Skills Heading')
            ->assertSee('Custom CTA Banner');

        // Verify module deletion works
        $module = $course->modules()->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.courses.modules.destroy', [$course, $module]))->assertRedirect();
        $this->assertEquals(0, $course->fresh()->modules()->count());
    }

    public function test_course_catalogue_filters_by_online_offline_and_recorded_categories(): void
    {
        $this->get(route('courses.index', ['category' => 'online']))
            ->assertOk()
            ->assertSee('Online Beautification Course')
            ->assertDontSee('Professional Beautification Course (1 Month)');

        $this->get(route('courses.index', ['category' => 'offline']))
            ->assertOk()
            ->assertSee('Professional Beautification Course (1 Month)')
            ->assertDontSee('Online Beautification Course');

        $this->get(route('courses.index', ['category' => 'recorded']))
            ->assertOk()
            ->assertSee('Nanoplastia Hair Treatment Master Class (Recorded Course)')
            ->assertDontSee('Online Beautification Course');
    }

    public function test_all_courses_page_displays_student_reviews_section(): void
    {
        $this->get(route('courses.index'))
            ->assertOk()
            ->assertSee('id="course-reviews"', false)
            ->assertSee('Maliha Chowdhury')
            ->assertSee('Nusrat Jahan');
    }
}
