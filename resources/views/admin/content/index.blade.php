@extends('layouts.admin')

@section('title', 'Content & Website Settings')
@section('heading', 'CMS, Blog, FAQs & Website Settings')

@section('content')
<div class="grid lg:grid-cols-2 gap-6 text-sm">
    <form method="POST" action="{{ route('admin.content.settings.update') }}" class="bg-white rounded-xl border border-stone-200 p-5 space-y-3">
        @csrf
        <h2 class="font-semibold text-base">Website & Brand Settings</h2>
        <div>
            <label class="block text-xs font-semibold mb-1">Site Name</label>
            <input type="text" name="site_name" value="{{ $settings['site_name'] ?? '' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Hero Title</label>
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
        <div class="pt-2 border-t border-stone-100 space-y-2">
            <div class="text-xs font-bold text-amber-700">Checkout Payment Numbers (bKash / Nagad / Rocket)</div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-semibold mb-1">bKash Number</label>
                    <input type="text" name="bkash_number" value="{{ $settings['bkash_number'] ?? '01632956412' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nagad Number</label>
                    <input type="text" name="nagad_number" value="{{ $settings['nagad_number'] ?? '01816692115' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Rocket Number</label>
                    <input type="text" name="rocket_number" value="{{ $settings['rocket_number'] ?? '01886092117' }}" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
            </div>
        </div>
        <div class="pt-2 border-t border-stone-100 space-y-2">
            <div class="text-xs font-bold text-amber-700">EPS Payment Gateway (Online Payment)</div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold mb-1">EPS Gateway Status</label>
                    <select name="eps_enabled" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                        <option value="0" @selected(($settings['eps_enabled'] ?? '0') === '0')>Disabled</option>
                        <option value="1" @selected(($settings['eps_enabled'] ?? '0') === '1')>Enabled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Environment Mode</label>
                    <select name="eps_mode" class="w-full rounded-lg border border-stone-300 px-2 py-1.5">
                        <option value="sandbox" @selected(($settings['eps_mode'] ?? 'sandbox') === 'sandbox')>Sandbox (Testing)</option>
                        <option value="live" @selected(($settings['eps_mode'] ?? 'sandbox') === 'live')>Live (Production)</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold mb-1">EPS Username</label>
                    <input type="text" name="eps_username" value="{{ $settings['eps_username'] ?? '' }}" placeholder="merchant@example.com" class="w-full rounded-lg border border-stone-300 px-3 py-1.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">EPS Password</label>
                    <div class="relative">
                        <input type="password" name="eps_password" value="{{ $settings['eps_password'] ?? '' }}" autocomplete="new-password" class="w-full rounded-lg border border-stone-300 pl-3 pr-9 py-1.5">
                        <button type="button" onclick="const i=this.previousElementSibling; i.type=i.type==='password'?'text':'password';" class="absolute inset-y-0 right-0 px-2.5 text-xs text-stone-500 hover:text-stone-800">Show</button>
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">EPS Hash Key</label>
                <div class="relative">
                    <input type="password" name="eps_hash_key" value="{{ $settings['eps_hash_key'] ?? '' }}" autocomplete="off" class="w-full rounded-lg border border-stone-300 pl-3 pr-12 py-1.5 font-mono text-xs">
                    <button type="button" onclick="const i=this.previousElementSibling; i.type=i.type==='password'?'text':'password';" class="absolute inset-y-0 right-0 px-2.5 text-xs text-stone-500 hover:text-stone-800">Show</button>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold mb-1">EPS Merchant ID</label>
                    <input type="text" name="eps_merchant_id" value="{{ $settings['eps_merchant_id'] ?? '' }}" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 font-mono text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">EPS Store ID</label>
                    <input type="text" name="eps_store_id" value="{{ $settings['eps_store_id'] ?? '' }}" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 font-mono text-xs">
                </div>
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
