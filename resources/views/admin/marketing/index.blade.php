@extends('layouts.admin')
@section('title', 'Marketing & Growth')
@section('heading', 'Campaigns, Banners, Referrals & Subscribers')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="space-y-6 text-xs">
    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Campaigns --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Marketing Campaigns</h2>
            <form method="POST" action="{{ route('admin.marketing.campaigns.store') }}" class="grid sm:grid-cols-3 gap-2">
                @csrf
                <input type="text" name="name" required placeholder="Campaign Name *" class="rounded-xl border px-3 py-2">
                <input type="text" name="objective" placeholder="Objective" class="rounded-xl border px-3 py-2">
                <input type="text" name="source" value="facebook" required placeholder="Source" class="rounded-xl border px-3 py-2">
                <input type="number" step="0.01" name="budget" placeholder="Budget ({{ $currency }})" class="rounded-xl border px-3 py-2">
                <select name="status" class="rounded-xl border px-3 py-2">
                    <option value="draft">Draft</option>
                    <option value="active">Active</option>
                    <option value="paused">Paused</option>
                    <option value="completed">Completed</option>
                </select>
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Add Campaign</button>
            </form>
            <div class="divide-y divide-stone-100">
                @forelse($campaigns as $c)
                    <div class="py-2 flex justify-between">
                        <div><strong>{{ $c->name }}</strong> ({{ $c->source }})</div>
                        <span>{{ $currency }}{{ number_format($c->budget) }} · {{ ucfirst($c->status) }}</span>
                    </div>
                @empty
                    <div class="text-stone-500 py-2">No campaigns yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Promo Banners & Popups --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Promotional Banners &amp; Popups</h2>
            <form method="POST" action="{{ route('admin.marketing.banners.store') }}" class="grid sm:grid-cols-2 gap-2">
                @csrf
                <input type="text" name="title" required placeholder="Banner Title *" class="rounded-xl border px-3 py-2">
                <select name="type" class="rounded-xl border px-3 py-2">
                    <option value="banner">Top Banner</option>
                    <option value="popup">Popup Modal</option>
                </select>
                <input type="text" name="message" required placeholder="Promo Message *" class="rounded-xl border px-3 py-2 sm:col-span-2">
                <input type="text" name="cta_text" placeholder="CTA Button Text" class="rounded-xl border px-3 py-2">
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Save Banner</button>
            </form>
            <div class="divide-y divide-stone-100">
                @forelse($banners as $b)
                    <div class="py-2 flex justify-between">
                        <span><strong>{{ $b->title }}</strong> ({{ ucfirst($b->type) }})</span>
                        <span>{{ $b->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                @empty
                    <div class="text-stone-500 py-2">No banners configured.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Referral Codes --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Referral Codes</h2>
            <form method="POST" action="{{ route('admin.marketing.referrals.store') }}" class="grid sm:grid-cols-4 gap-2">
                @csrf
                <input type="text" name="code" required placeholder="Code *" class="rounded-xl border px-3 py-2 uppercase">
                <input type="text" name="referrer_name" required placeholder="Referrer *" class="rounded-xl border px-3 py-2">
                <input type="hidden" name="reward_type" value="percentage">
                <input type="number" name="reward_value" value="10" required class="rounded-xl border px-3 py-2" placeholder="Reward %">
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Create</button>
            </form>
            <div class="divide-y divide-stone-100">
                @forelse($referrals as $r)
                    <div class="py-2 flex justify-between">
                        <span class="font-mono font-bold">{{ $r->code }} — {{ $r->referrer_name }}</span>
                        <span>{{ $r->conversions_count }} conversions</span>
                    </div>
                @empty
                    <div class="text-stone-500 py-2">No referral codes yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Newsletter Subscribers --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Newsletter Subscribers</h2>
            <form method="POST" action="{{ route('admin.marketing.subscribers.store') }}" class="grid sm:grid-cols-3 gap-2">
                @csrf
                <input type="email" name="email" required placeholder="Email *" class="rounded-xl border px-3 py-2">
                <input type="text" name="name" placeholder="Name" class="rounded-xl border px-3 py-2">
                <button class="px-4 py-2 rounded-xl bg-stone-950 text-amber-300 font-semibold cursor-pointer">Add Subscriber</button>
            </form>
            <div class="divide-y divide-stone-100">
                @forelse($subscribers as $sub)
                    <div class="py-2 flex justify-between">
                        <span>{{ $sub->email }}</span>
                        <span class="text-stone-500">{{ ucfirst($sub->source) }}</span>
                    </div>
                @empty
                    <div class="text-stone-500 py-2">No subscribers yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
