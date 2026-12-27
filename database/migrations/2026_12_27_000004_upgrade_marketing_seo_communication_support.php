<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('og_title')->nullable()->after('meta_description');
            $table->text('og_description')->nullable()->after('og_title');
            $table->string('og_image')->nullable()->after('og_description');
            $table->string('canonical_url')->nullable()->after('og_image');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->string('status', 30)->default('published')->after('is_published'); // draft, review, published, archived
            $table->string('og_title')->nullable()->after('meta_description');
            $table->text('og_description')->nullable()->after('og_title');
            $table->string('canonical_url')->nullable()->after('og_description');
        });

        Schema::create('url_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path')->unique();
            $table->string('to_path');
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('hits_count')->default(0);
            $table->timestamps();
        });

        Schema::create('marketing_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('objective', 120)->nullable();
            $table->string('source', 60)->default('facebook');
            $table->string('landing_url')->nullable();
            $table->decimal('budget', 12, 2)->default(0);
            $table->decimal('spent', 12, 2)->default(0);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('status', 30)->default('draft'); // draft, active, paused, completed
            $table->unsignedInteger('conversions_count')->default(0);
            $table->timestamps();
        });

        Schema::create('promo_banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type', 20)->default('banner'); // banner, popup
            $table->text('message');
            $table->string('cta_text', 80)->nullable();
            $table->string('cta_url')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('referrer_name')->nullable();
            $table->string('reward_type', 20)->default('percentage'); // percentage, fixed
            $table->decimal('reward_value', 10, 2)->default(0);
            $table->unsignedInteger('conversions_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('name')->nullable();
            $table->string('source', 60)->default('website');
            $table->boolean('is_subscribed')->default(true);
            $table->timestamp('subscribed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('email_opt_in')->default(true)->after('last_login_at');
            $table->boolean('sms_opt_in')->default(false)->after('email_opt_in');
            $table->boolean('whatsapp_opt_in')->default(false)->after('sms_opt_in');
        });

        Schema::create('communication_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('event_key', 60)->default('custom');
            $table->string('channel', 20)->default('email'); // email, sms, whatsapp
            $table->string('subject')->nullable();
            $table->text('body');
            $table->json('variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('communication_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient');
            $table->string('channel', 20)->default('email');
            $table->string('event_key', 60)->default('custom');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->string('status', 40)->default('queued'); // queued, sent, skipped_no_provider, skipped_no_consent, failed
            $table->string('provider_note')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->string('priority', 20)->default('normal')->after('category'); // low, normal, high, urgent
            $table->foreignId('assigned_to')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->text('internal_notes')->nullable()->after('admin_reply');
            $table->timestamp('resolved_at')->nullable()->after('replied_at');
        });

        Schema::create('support_ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('message');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_replies');
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn(['priority', 'internal_notes', 'resolved_at']);
        });
        Schema::dropIfExists('communication_logs');
        Schema::dropIfExists('communication_templates');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email_opt_in', 'sms_opt_in', 'whatsapp_opt_in']);
        });
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('referral_codes');
        Schema::dropIfExists('promo_banners');
        Schema::dropIfExists('marketing_campaigns');
        Schema::dropIfExists('url_redirects');
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['status', 'og_title', 'og_description', 'canonical_url']);
        });
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['og_title', 'og_description', 'og_image', 'canonical_url']);
        });
    }
};
