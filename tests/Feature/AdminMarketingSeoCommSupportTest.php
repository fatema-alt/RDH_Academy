<?php

namespace Tests\Feature;

use App\Models\CommunicationLog;
use App\Models\Page;
use App\Models\Post;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminMarketingSeoCommSupportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_marketing_campaigns_banners_referrals_and_subscribers(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.marketing.index'))->assertOk();

        $this->actingAs($admin)->post(route('admin.marketing.campaigns.store'), [
            'name' => 'Winter Bridal Campaign',
            'objective' => 'Lead Generation',
            'source' => 'facebook',
            'budget' => 15000,
            'status' => 'active',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.marketing.banners.store'), [
            'title' => 'Eid Special Banner',
            'type' => 'banner',
            'message' => '15% off Bridal Masterclass',
            'is_active' => '1',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.marketing.referrals.store'), [
            'code' => 'habiba10',
            'referrer_name' => 'Habiba Akter',
            'reward_type' => 'percentage',
            'reward_value' => 10,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.marketing.subscribers.store'), [
            'email' => 'subscriber@example.com',
            'name' => 'Nadia',
        ])->assertRedirect();

        $this->assertDatabaseHas('marketing_campaigns', ['name' => 'Winter Bridal Campaign']);
        $this->assertDatabaseHas('promo_banners', ['title' => 'Eid Special Banner']);
        $this->assertDatabaseHas('referral_codes', ['code' => 'HABIBA10']);
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'subscriber@example.com']);
    }

    public function test_pages_seo_redirects_and_blog_workflow(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.pages.store'), [
            'title' => 'Bridal Scholarship',
            'meta_title' => 'Bridal Scholarship | RDH',
            'og_title' => 'Apply for RDH Scholarship',
            'canonical_url' => 'https://rdhacademy.com/bridal-scholarship',
            'is_published' => '1',
        ])->assertRedirect();

        $page = Page::where('slug', 'bridal-scholarship')->firstOrFail();
        $this->assertSame('Apply for RDH Scholarship', $page->og_title);

        $this->actingAs($admin)->post(route('admin.redirects.store'), [
            'from_path' => 'old-bridal',
            'to_path' => '/bridal-scholarship',
            'status_code' => 301,
        ])->assertRedirect();

        $this->assertDatabaseHas('url_redirects', ['from_path' => '/old-bridal', 'status_code' => 301]);

        $post = Post::create([
            'title' => 'Draft Skincare Guide',
            'slug' => 'draft-skincare-guide',
            'category_name' => 'Skincare',
            'author_name' => 'RDH',
            'content' => 'Guide body',
            'is_published' => false,
            'status' => 'draft',
        ]);

        $this->actingAs($admin)->patch(route('admin.posts.status', $post), [
            'status' => 'review',
        ])->assertRedirect();

        $this->assertSame('review', $post->fresh()->status);
        $this->assertFalse($post->fresh()->is_published);
    }

    public function test_communication_respects_consent_missing_provider_and_queues_email(): void
    {
        Mail::fake();
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();

        // WhatsApp without consent -> skipped_no_consent
        $this->actingAs($admin)->post(route('admin.communications.send'), [
            'user_id' => $student->id,
            'channel' => 'whatsapp',
            'event_key' => 'new_enrollment',
            'body' => 'Welcome {{name}}',
        ])->assertRedirect();

        $this->assertDatabaseHas('communication_logs', [
            'user_id' => $student->id,
            'channel' => 'whatsapp',
            'status' => 'skipped_no_consent',
        ]);

        // Give WhatsApp consent -> still no provider token configured -> skipped_no_provider (never pretends sent!)
        $this->actingAs($admin)->put(route('admin.communications.preferences', $student), [
            'email_opt_in' => '1',
            'whatsapp_opt_in' => '1',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.communications.send'), [
            'user_id' => $student->id,
            'channel' => 'whatsapp',
            'event_key' => 'upcoming_class',
            'body' => 'Class starts soon {{name}}',
        ])->assertRedirect();

        $this->assertDatabaseHas('communication_logs', [
            'user_id' => $student->id,
            'channel' => 'whatsapp',
            'status' => 'skipped_no_provider',
        ]);

        // Email -> dispatched & sent
        $this->actingAs($admin)->post(route('admin.communications.send'), [
            'user_id' => $student->id,
            'channel' => 'email',
            'event_key' => 'new_enrollment',
            'subject' => 'Welcome {{name}}',
            'body' => 'Hello {{name}}, your course is ready.',
        ])->assertRedirect();

        $this->assertDatabaseHas('communication_logs', [
            'user_id' => $student->id,
            'channel' => 'email',
            'status' => 'sent',
        ]);
    }

    public function test_support_ticket_priority_assignment_internal_notes_and_resolution(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $support = User::where('email', 'support@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();

        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-2026-001',
            'user_id' => $student->id,
            'subject' => 'Cannot open lesson 2',
            'category' => 'technical',
            'priority' => 'normal',
            'message' => 'Video buffer issue',
            'status' => 'open',
        ]);

        // Internal note does not overwrite student-facing admin_reply
        $this->actingAs($admin)->post(route('admin.tickets.reply', $ticket), [
            'status' => 'in_progress',
            'priority' => 'high',
            'assigned_to' => $support->id,
            'admin_reply' => 'Checking playback logs for this student.',
            'is_internal' => '1',
        ])->assertRedirect();

        $ticket->refresh();
        $this->assertSame('high', $ticket->priority);
        $this->assertSame($support->id, $ticket->assigned_to);
        $this->assertNull($ticket->admin_reply);
        $this->assertDatabaseHas('support_ticket_replies', [
            'support_ticket_id' => $ticket->id,
            'is_internal' => true,
        ]);

        // Public resolution reply sets resolved_at
        $this->actingAs($support)->post(route('admin.tickets.reply', $ticket), [
            'status' => 'resolved',
            'priority' => 'high',
            'admin_reply' => 'Issue fixed, please refresh your player.',
        ])->assertRedirect();

        $this->assertNotNull($ticket->fresh()->resolved_at);
    }

    public function test_end_to_end_notifications_for_tickets_staff_and_sms_provider(): void
    {
        Mail::fake();
        \Illuminate\Support\Facades\Http::fake([
            'https://sms.example.test/*' => \Illuminate\Support\Facades\Http::response(['ok' => true], 200),
        ]);

        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $student->update(['email_opt_in' => true, 'sms_opt_in' => true, 'phone' => '01711112222']);

        // 1. Student submits a support ticket -> staff receives in-app notification & can mark read
        $this->actingAs($student)->post(route('student.tickets.store'), [
            'subject' => 'Login assistance needed',
            'category' => 'general',
            'message' => 'Please help with my account.',
        ])->assertRedirect();

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $admin->id,
            'type' => 'support',
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Login assistance needed');

        $this->actingAs($admin)->post(route('admin.notifications.read'))->assertRedirect();
        $this->assertSame(0, \App\Models\UserNotification::where('user_id', $admin->id)->whereNull('read_at')->count());

        // 2. Admin replies to ticket -> student receives in-app notification + automated email
        $ticket = SupportTicket::where('user_id', $student->id)->latest()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.tickets.reply', $ticket), [
            'status' => 'in_progress',
            'admin_reply' => 'We have reset your session.',
        ])->assertRedirect();

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $student->id,
            'type' => 'info',
            'action_url' => route('student.tickets'),
        ]);
        $this->assertDatabaseHas('communication_logs', [
            'user_id' => $student->id,
            'event_key' => 'support_ticket_reply',
            'channel' => 'email',
            'status' => 'sent',
        ]);

        // Student notifications page renders clickable action_url
        $this->actingAs($student)->get(route('student.notifications'))
            ->assertOk()
            ->assertSee(route('student.tickets'));

        // 3. SMS with token but no endpoint URL -> skipped_no_provider; with URL -> sent via HTTP
        \App\Models\Setting::setValue('sms_api_key', 'test-sms-token', 'communication');
        $this->actingAs($admin)->post(route('admin.communications.send'), [
            'user_id' => $student->id,
            'channel' => 'sms',
            'event_key' => 'custom_notice',
            'body' => 'Hello {{name}}',
        ])->assertRedirect();

        $this->assertDatabaseHas('communication_logs', [
            'user_id' => $student->id,
            'channel' => 'sms',
            'status' => 'skipped_no_provider',
        ]);

        \App\Models\Setting::setValue('sms_gateway_url', 'https://sms.example.test/send', 'communication');
        $this->actingAs($admin)->post(route('admin.communications.send'), [
            'user_id' => $student->id,
            'channel' => 'sms',
            'event_key' => 'custom_notice',
            'body' => 'Hello again {{name}}',
        ])->assertRedirect();

        $this->assertDatabaseHas('communication_logs', [
            'user_id' => $student->id,
            'channel' => 'sms',
            'status' => 'sent',
        ]);
    }
}
