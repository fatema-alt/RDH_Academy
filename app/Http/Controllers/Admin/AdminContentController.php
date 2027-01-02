<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminContentController extends Controller
{
    public function index(): View
    {
        $posts = Post::latest()->get();
        $testimonials = Testimonial::orderBy('sort_order')->get();
        $faqs = Faq::orderBy('sort_order')->get();
        $enquiries = Enquiry::latest()->take(20)->get();
        $settings = Setting::pluck('value', 'key');

        return view('admin.content.index', compact('posts', 'testimonials', 'faqs', 'enquiries', 'settings'));
    }

    public function storePost(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'category_name' => ['required', 'string', 'max:80'],
            'author_name' => ['required', 'string', 'max:80'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:300'],
        ]);

        $post = Post::create(array_merge($data, [
            'slug' => Str::slug($data['title']) . '-' . Str::lower(Str::random(4)),
            'is_published' => true,
            'published_at' => now(),
        ]));

        AuditLog::record('post.created', $post, ['title' => $post->title]);
        return back()->with('status', 'Blog post published.');
    }

    public function storeTestimonial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_name' => ['required', 'string', 'max:120'],
            'course_title' => ['nullable', 'string', 'max:150'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'quote' => ['required', 'string', 'max:1000'],
        ]);

        Testimonial::create($data);
        return back()->with('status', 'Testimonial added.');
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:60'],
        ]);

        Faq::create($data);
        return back()->with('status', 'FAQ added.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'notification_sound_enabled' => ['nullable', 'in:0,1'],
            'notification_sound_file' => ['nullable', 'file', 'mimes:mp3,wav,ogg,m4a,aac,webm,flac', 'max:5120'],
        ]);

        $keys = [
            'site_name', 'site_tagline', 'primary_color', 'accent_color',
            'contact_phone', 'contact_email', 'contact_address',
            'support_phone', 'whatsapp_number', 'messenger_url',
            'hero_title', 'hero_subtitle', 'footer_about',
            'facebook_url', 'instagram_url', 'youtube_url',
            'meta_pixel_id', 'ga4_id', 'gtm_id', 'stape_server_url', 'tiktok_pixel_id',
            'upgrade_alert_enabled', 'upgrade_alert_after_days', 'upgrade_alert_title', 'upgrade_alert_message', 'upgrade_alert_coupon',
            'bkash_number', 'nagad_number', 'rocket_number',
            'eps_enabled', 'eps_mode', 'eps_username', 'eps_password', 'eps_hash_key', 'eps_merchant_id', 'eps_store_id',
            'max_registered_devices', 'max_concurrent_playback', 'new_device_otp_required',
            'student_device_removal_allowed', 'ip_monitoring_enabled', 'ip_change_notification_enabled',
            'ip_alert_threshold_24h', 'playback_session_ttl_minutes', 'ip_log_retention_days',
            'notification_sound_enabled',
        ];

        foreach ($keys as $key) {
            if ($request->has($key)) {
                Setting::setValue($key, $request->input($key));
            }
        }

        if ($request->filled('hero_title') || $request->filled('hero_subtitle')) {
            $builder = app(\App\Services\LandingPageBuilderService::class);
            $homeSections = $builder->getSectionsForPage('home');
            $updated = false;
            foreach ($homeSections as &$sec) {
                if (($sec['type'] ?? '') === 'home_hero') {
                    if ($request->filled('hero_title')) {
                        $sec['heading'] = (string) $request->input('hero_title');
                        $updated = true;
                    }
                    if ($request->filled('hero_subtitle')) {
                        $sec['subtitle'] = (string) $request->input('hero_subtitle');
                        $updated = true;
                    }
                }
            }
            unset($sec);
            if ($updated) {
                $builder->saveSectionsForPage('home', $homeSections);
            }
        }

        if ($request->boolean('remove_notification_sound')) {
            $oldPath = Setting::getValue('notification_sound_path');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            Setting::setValue('notification_sound_path', null, 'notifications');
            Setting::setValue('notification_sound_name', null, 'notifications');
        }

        if ($request->hasFile('notification_sound_file')) {
            $oldPath = Setting::getValue('notification_sound_path');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $file = $request->file('notification_sound_file');
            $path = $file->store('sounds', 'public');

            Setting::setValue('notification_sound_path', $path, 'notifications');
            Setting::setValue('notification_sound_name', $file->getClientOriginalName(), 'notifications');
        }

        AuditLog::record('settings.updated', null, ['updated_by' => auth()->user()->email]);
        return back()->with('status', 'Website settings saved.');
    }

    public function updateEnquiry(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,contacted,closed'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $enquiry->update($data);
        return back()->with('status', 'Enquiry updated.');
    }
}
