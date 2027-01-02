@extends('layouts.admin')

@section('title', 'Content & Website Settings')
@section('heading', 'CMS, Blog, FAQs & Website Settings')

@section('content')
<div class="grid lg:grid-cols-2 gap-6 text-sm">
    <form method="POST" action="{{ route('admin.content.settings.update') }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-stone-200 p-5 space-y-3">
        @csrf
        <h2 class="font-semibold text-base">Website & Brand Settings</h2>
        <div>
            <label class="block text-xs font-semibold mb-1">Site Name</label>
            <input type="text" name="site_name" value="{{ $settings['site_name'] ?? '' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
        </div>
        <div>
            <div class="flex items-center justify-between gap-2 mb-1">
                <label class="block text-xs font-semibold">Hero Title</label>
                <a href="{{ route('admin.landing-builder', ['page' => 'home']) }}" class="text-[11px] font-semibold text-amber-700 hover:underline">
                    Edit Full Home Page in Visual Builder &rarr;
                </a>
            </div>
            <input type="text" name="hero_title" value="{{ $settings['hero_title'] ?? '' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Hero Subtitle</label>
            <textarea name="hero_subtitle" rows="2" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">{{ $settings['hero_subtitle'] ?? '' }}</textarea>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold mb-1">Contact Phone</label>
                <input type="text" name="contact_phone" value="{{ $settings['contact_phone'] ?? '' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Contact Email</label>
                <input type="text" name="contact_email" value="{{ $settings['contact_email'] ?? '' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs font-semibold mb-1">WhatsApp Number</label>
                <input type="text" name="whatsapp_number" value="{{ $settings['whatsapp_number'] ?? '' }}" placeholder="e.g. 01816692116" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Support Phone (Optional)</label>
                <input type="text" name="support_phone" value="{{ $settings['support_phone'] ?? '' }}" placeholder="Defaults to Contact Phone" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Messenger URL (Optional)</label>
                <input type="text" name="messenger_url" value="{{ $settings['messenger_url'] ?? '' }}" placeholder="https://m.me/yourpage" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
            </div>
        </div>
        <div class="pt-2 border-t border-stone-100">
            <div class="text-xs font-bold text-amber-700 mb-2">Ads &amp; Analytics Tracking IDs</div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold mb-1">Meta Pixel ID</label>
                    <input type="text" name="meta_pixel_id" value="{{ $settings['meta_pixel_id'] ?? '' }}" placeholder="e.g. 1234567890" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">GA4 Measurement ID</label>
                    <input type="text" name="ga4_id" value="{{ $settings['ga4_id'] ?? '' }}" placeholder="e.g. G-XXXXXXXXXX" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">GTM Container ID</label>
                    <input type="text" name="gtm_id" value="{{ $settings['gtm_id'] ?? 'GTM-MPXK36F7' }}" placeholder="e.g. GTM-MPXK36F7" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">TikTok Pixel ID</label>
                    <input type="text" name="tiktok_pixel_id" value="{{ $settings['tiktok_pixel_id'] ?? '' }}" placeholder="e.g. CXXXXXXXXX" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-semibold mb-1">Stape.io Server Container URL (Optional)</label>
                    <input type="url" name="stape_server_url" value="{{ $settings['stape_server_url'] ?? '' }}" placeholder="https://gtm.yourdomain.com" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
            </div>
        </div>
        <div class="pt-2 border-t border-stone-100 space-y-2">
            <div class="text-xs font-bold text-amber-700">Free-to-Pro Upgrade Alert (Student Portal)</div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-semibold mb-1">Status</label>
                    <select name="upgrade_alert_enabled" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                        <option value="1" @selected(($settings['upgrade_alert_enabled'] ?? '1') === '1')>Enabled</option>
                        <option value="0" @selected(($settings['upgrade_alert_enabled'] ?? '1') === '0')>Disabled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Show After (Days)</label>
                    <input type="number" min="0" name="upgrade_alert_after_days" value="{{ $settings['upgrade_alert_after_days'] ?? '0' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Promo Coupon</label>
                    <input type="text" name="upgrade_alert_coupon" value="{{ $settings['upgrade_alert_coupon'] ?? 'RDH10' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Alert Title</label>
                <input type="text" name="upgrade_alert_title" value="{{ $settings['upgrade_alert_title'] ?? 'Ready to Go Pro? Unlock Full RDH Certification Courses!' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Alert Message</label>
                <textarea name="upgrade_alert_message" rows="2" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">{{ $settings['upgrade_alert_message'] ?? 'You are currently on Free Session access. Upgrade to a Pro paid course to unlock full HD practical modules, downloadable guides, and your verifiable RDH certificate.' }}</textarea>
            </div>
        </div>
        <div class="pt-2 border-t border-stone-100">
            <div class="rounded-xl border border-amber-200/80 bg-amber-50/60 p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <div class="text-xs font-bold text-amber-800">Payment Gateways &amp; Checkout Methods</div>
                    <p class="text-[11px] text-stone-600 mt-0.5">Manage EPS, bKash, Nagad, Rocket, and Offline Cash/Bank toggles in the dedicated Payment Settings screen.</p>
                </div>
                <a href="{{ route('admin.finance.payment-settings') }}" class="px-3 py-1.5 rounded-lg bg-amber-700 text-white text-xs font-semibold hover:bg-amber-800 whitespace-nowrap">
                    Open Payment Settings &rarr;
                </a>
            </div>
        </div>
        <div class="pt-2 border-t border-stone-100 space-y-2">
            <div class="text-xs font-bold text-amber-700">Device &amp; Soft IP Security Policy</div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <div>
                    <label class="block text-xs font-semibold mb-1">Max Devices</label>
                    <input type="number" min="1" name="max_registered_devices" value="{{ $settings['max_registered_devices'] ?? '2' }}" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Max Playback</label>
                    <input type="number" min="1" name="max_concurrent_playback" value="{{ $settings['max_concurrent_playback'] ?? '1' }}" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">New Device OTP</label>
                    <select name="new_device_otp_required" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                        <option value="1" @selected(($settings['new_device_otp_required'] ?? '1') === '1')>Enabled</option>
                        <option value="0" @selected(($settings['new_device_otp_required'] ?? '1') === '0')>Disabled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Student Removal</label>
                    <select name="student_device_removal_allowed" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                        <option value="1" @selected(($settings['student_device_removal_allowed'] ?? '1') === '1')>Allowed</option>
                        <option value="0" @selected(($settings['student_device_removal_allowed'] ?? '1') === '0')>Admin Only</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">IP Monitoring</label>
                    <select name="ip_monitoring_enabled" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                        <option value="1" @selected(($settings['ip_monitoring_enabled'] ?? '1') === '1')>Soft Monitoring</option>
                        <option value="0" @selected(($settings['ip_monitoring_enabled'] ?? '1') === '0')>Disabled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">IP Alerts (User)</label>
                    <select name="ip_change_notification_enabled" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                        <option value="0" @selected(($settings['ip_change_notification_enabled'] ?? '0') === '0')>Disabled</option>
                        <option value="1" @selected(($settings['ip_change_notification_enabled'] ?? '0') === '1')>Enabled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">24h IP Alert Threshold</label>
                    <input type="number" min="2" name="ip_alert_threshold_24h" value="{{ $settings['ip_alert_threshold_24h'] ?? '5' }}" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Playback TTL (min)</label>
                    <input type="number" min="2" name="playback_session_ttl_minutes" value="{{ $settings['playback_session_ttl_minutes'] ?? '10' }}" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                </div>
            </div>
        </div>
        @php
            $soundEnabled = ($settings['notification_sound_enabled'] ?? '1') === '1';
            $soundPath = $settings['notification_sound_path'] ?? null;
            $soundName = $settings['notification_sound_name'] ?? ($soundPath ? basename($soundPath) : null);
            $soundUrl = ($soundPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($soundPath))
                ? \Illuminate\Support\Facades\Storage::disk('public')->url($soundPath)
                : null;
        @endphp
        <div class="pt-3 border-t border-stone-100 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <div class="text-xs font-bold text-amber-700">Notification Sound</div>
                    <p class="text-[11px] text-stone-500">Play an alert sound when a new notification arrives in the Admin Panel or Student Portal.</p>
                </div>
                <button type="button" onclick="window.rdhPlayNotificationSound && window.rdhPlayNotificationSound(true)" class="px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-50 text-amber-800 text-[11px] font-semibold hover:bg-amber-100 cursor-pointer">
                    Test Sound
                </button>
            </div>
            <div class="grid sm:grid-cols-3 gap-3 items-start">
                <div>
                    <label class="block text-xs font-semibold mb-1">Sound Alerts</label>
                    <select name="notification_sound_enabled" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                        <option value="1" @selected($soundEnabled)>Enabled</option>
                        <option value="0" @selected(!$soundEnabled)>Disabled</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Upload Custom Sound (MP3, WAV, OGG, M4A, AAC, WebM, FLAC — max 5 MB)</label>
                    <input type="file" name="notification_sound_file" accept=".mp3,.wav,.ogg,.m4a,.aac,.webm,.flac,audio/*"
                           class="w-full rounded-lg border border-stone-300 px-2.5 py-1 text-xs file:mr-3 file:rounded-md file:border-0 file:bg-amber-50 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-amber-800 hover:file:bg-amber-100">
                </div>
            </div>
            @if($soundUrl)
                <div class="rounded-lg border border-stone-200 bg-stone-50 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="text-[11px] font-semibold text-stone-700 truncate">Current Sound: {{ $soundName }}</div>
                        <audio controls preload="none" src="{{ $soundUrl }}" class="h-8 max-w-full"></audio>
                    </div>
                    <label class="inline-flex items-center gap-1.5 text-[11px] font-medium text-rose-700 cursor-pointer select-none shrink-0">
                        <input type="checkbox" name="remove_notification_sound" value="1" class="rounded border-stone-300 text-rose-600">
                        <span>Remove &amp; use default chime</span>
                    </label>
                </div>
            @else
                <div class="text-[11px] text-stone-500">Using built-in default notification chime. Upload any audio file above to customize it.</div>
            @endif
        </div>
        <button class="px-4 py-2 rounded-lg bg-stone-950 text-amber-400 border border-amber-500/30 text-xs font-semibold">Save Settings</button>
    </form>

    <form method="POST" action="{{ route('admin.content.posts.store') }}" class="bg-white rounded-xl border border-stone-200 p-5 space-y-3">
        @csrf
        <h2 class="font-semibold text-base">Publish Blog Article</h2>
        <input type="text" name="title" placeholder="Article Title" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
        <div class="grid grid-cols-2 gap-3">
            <input type="text" name="category_name" value="Beautification Tips" required class="rounded-lg border border-stone-300 px-3 py-1.5">
            <input type="text" name="author_name" value="{{ auth()->user()->name }}" required class="rounded-lg border border-stone-300 px-3 py-1.5">
        </div>
        <textarea name="excerpt" rows="2" placeholder="Short excerpt..." class="w-full rounded-lg border border-stone-300 px-3 py-1.5"></textarea>
        <textarea name="content" rows="4" placeholder="Article body..." required class="w-full rounded-lg border border-stone-300 px-3 py-1.5"></textarea>
        <button class="px-4 py-2 rounded-lg bg-stone-900 text-white text-xs font-semibold">Publish Article</button>
    </form>

    <div class="bg-white rounded-xl border border-stone-200 p-5 space-y-3 lg:col-span-2">
        <h2 class="font-semibold text-base">Recent Contact Enquiries</h2>
        <div class="divide-y divide-stone-100 text-xs">
            @foreach($enquiries as $enq)
                <form method="POST" action="{{ route('admin.content.enquiries.update', $enq) }}" class="py-3 flex flex-wrap items-center justify-between gap-3">
                    @csrf @method('PUT')
                    <div>
                        <div class="font-semibold">{{ $enq->name }} ({{ $enq->email }} {{ $enq->phone ? "• {$enq->phone}" : '' }})</div>
                        <div class="text-stone-600">{{ $enq->subject }} — {{ $enq->message }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <select name="status" class="rounded border border-stone-300 px-2 py-1">
                            @foreach(['new', 'contacted', 'closed'] as $st)
                                <option value="{{ $st }}" @selected($enq->status === $st)>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                        <button class="px-3 py-1 rounded bg-stone-900 text-white font-semibold">Save</button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
</div>
@endsection
