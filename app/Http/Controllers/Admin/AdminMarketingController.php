<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MarketingCampaign;
use App\Models\NewsletterSubscriber;
use App\Models\PromoBanner;
use App\Models\ReferralCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminMarketingController extends Controller
{
    public function index(): View
    {
        $campaigns = MarketingCampaign::latest()->paginate(10, ['*'], 'camp_page');
        $banners = PromoBanner::latest()->get();
        $referrals = ReferralCode::with('user')->latest()->get();
        $subscribers = NewsletterSubscriber::latest('subscribed_at')->paginate(15, ['*'], 'sub_page');

        return view('admin.marketing.index', compact('campaigns', 'banners', 'referrals', 'subscribers'));
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'objective' => ['nullable', 'string', 'max:120'],
            'source' => ['required', 'string', 'max:60'],
            'landing_url' => ['nullable', 'string', 'max:255'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', 'in:draft,active,paused,completed'],
        ]);

        $campaign = MarketingCampaign::create(array_merge($data, ['budget' => $data['budget'] ?? 0]));
        AuditLog::record('marketing_campaign.created', $campaign, ['name' => $campaign->name]);

        return back()->with('status', "Campaign '{$campaign->name}' created.");
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:banner,popup'],
            'message' => ['required', 'string', 'max:1000'],
            'cta_text' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        PromoBanner::create(array_merge($data, ['is_active' => $request->boolean('is_active', true)]));

        return back()->with('status', 'Promotional banner/popup saved.');
    }

    public function storeReferral(Request $request): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:referral_codes,code'],
            'referrer_name' => ['required', 'string', 'max:120'],
            'reward_type' => ['required', 'in:percentage,fixed'],
            'reward_value' => ['required', 'numeric', 'min:0'],
        ]);

        ReferralCode::create(array_merge($data, ['is_active' => true]));

        return back()->with('status', "Referral code {$data['code']} created.");
    }

    public function storeSubscriber(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);

        NewsletterSubscriber::updateOrCreate(
            ['email' => strtolower(trim($data['email']))],
            ['name' => $data['name'] ?? null, 'source' => 'admin', 'is_subscribed' => true, 'subscribed_at' => now()]
        );

        return back()->with('status', 'Newsletter subscriber saved.');
    }
}
