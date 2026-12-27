@extends('layouts.admin')
@section('title', 'Payment Settings')
@section('heading', 'Payment Gateway & Method Settings')

@section('content')
@php
    $canUpdate = auth()->user()->hasAnyPermission('settings.manage|content.manage');
@endphp

<div class="max-w-5xl space-y-6 text-xs">
    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-emerald-900 font-medium">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-rose-900">
            <ul class="list-disc pl-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-3xl border border-white/60 bg-white/75 backdrop-blur-xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-[11px] uppercase tracking-[0.16em] text-amber-800/80 font-semibold">Sales &amp; Finance Configuration</p>
            <h2 class="text-lg font-semibold text-stone-900 mt-0.5">Enable, Disable &amp; Configure Payment Methods</h2>
            <p class="text-stone-600 mt-1">Control which online, manual MFS, and offline payment channels are active across student checkout and admin recording.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.orders.index') }}" class="px-4 py-2 rounded-xl border border-stone-200 bg-white/80 text-stone-700 font-semibold hover:bg-stone-50">Orders</a>
            <a href="{{ route('admin.finance.payments') }}" class="px-4 py-2 rounded-xl border border-stone-200 bg-white/80 text-stone-700 font-semibold hover:bg-stone-50">Payments &amp; Offline</a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.finance.payment-settings.update') }}" class="space-y-6">
        @csrf

        {{-- EPS Online Payment Gateway --}}
        <div class="rounded-3xl border border-white/60 bg-white/75 backdrop-blur-xl shadow-sm p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-stone-200/70">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-2.5 w-2.5 rounded-full {{ ($settings['eps_enabled'] ?? '0') === '1' ? 'bg-emerald-500' : 'bg-stone-300' }}"></span>
                        <h3 class="text-base font-semibold text-stone-900">EPS Online Payment Gateway</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ ($settings['eps_enabled'] ?? '0') === '1' ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-100 text-stone-600' }}">
                            {{ ($settings['eps_enabled'] ?? '0') === '1' ? 'Enabled' : 'Disabled' }}
                        </span>
                    </div>
                    <p class="text-stone-600 mt-1">Automated instant verification &amp; course unlock via Cards, bKash, Nagad, Rocket, and Net Banking.</p>
                </div>

                <label class="inline-flex items-center gap-2.5 px-4 py-2 rounded-2xl border border-stone-200 bg-white/90 cursor-pointer select-none">
                    <input type="hidden" name="eps_enabled" value="0">
                    <input type="checkbox" name="eps_enabled" value="1" @checked(($settings['eps_enabled'] ?? '0') === '1') @disabled(!$canUpdate) class="h-4 w-4 rounded border-stone-300 text-emerald-700 focus:ring-emerald-600">
                    <span class="font-semibold text-stone-800">Enable EPS Gateway</span>
                </label>
            </div>

            <div class="grid md:grid-cols-3 gap-4">
                <div>
                    <label class="block font-medium text-stone-700 mb-1">Environment Mode</label>
                    <select name="eps_mode" @disabled(!$canUpdate) class="w-full rounded-xl border border-stone-200 bg-white/90 px-3 py-2">
                        <option value="sandbox" @selected(($settings['eps_mode'] ?? 'sandbox') === 'sandbox')>Sandbox (Testing)</option>
                        <option value="live" @selected(($settings['eps_mode'] ?? 'sandbox') === 'live')>Live (Production)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-stone-700 mb-1">EPS Username</label>
                    <input type="text" name="eps_username" value="{{ old('eps_username', $settings['eps_username'] ?? '') }}" @disabled(!$canUpdate) placeholder="EPS API Username" class="w-full rounded-xl border border-stone-200 bg-white/90 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-stone-700 mb-1">EPS Password <span class="text-stone-400">(blank keeps saved)</span></label>
                    <input type="password" name="eps_password" value="" @disabled(!$canUpdate) placeholder="{{ !empty($settings['eps_password']) ? '•••••••• (saved)' : 'EPS API Password' }}" class="w-full rounded-xl border border-stone-200 bg-white/90 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-stone-700 mb-1">EPS Hash Key <span class="text-stone-400">(blank keeps saved)</span></label>
                    <input type="password" name="eps_hash_key" value="" @disabled(!$canUpdate) placeholder="{{ !empty($settings['eps_hash_key']) ? '•••••••• (saved)' : 'EPS HMAC Hash Key' }}" class="w-full rounded-xl border border-stone-200 bg-white/90 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-stone-700 mb-1">Merchant ID</label>
                    <input type="text" name="eps_merchant_id" value="{{ old('eps_merchant_id', $settings['eps_merchant_id'] ?? '') }}" @disabled(!$canUpdate) placeholder="EPS Merchant ID" class="w-full rounded-xl border border-stone-200 bg-white/90 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-stone-700 mb-1">Store ID</label>
                    <input type="text" name="eps_store_id" value="{{ old('eps_store_id', $settings['eps_store_id'] ?? '') }}" @disabled(!$canUpdate) placeholder="EPS Store ID" class="w-full rounded-xl border border-stone-200 bg-white/90 px-3 py-2">
                </div>
            </div>
        </div>

        {{-- Manual Mobile Financial Services (bKash / Nagad / Rocket) --}}
        <div class="rounded-3xl border border-white/60 bg-white/75 backdrop-blur-xl shadow-sm p-6 space-y-5">
            <div class="pb-3 border-b border-stone-200/70">
                <h3 class="text-base font-semibold text-stone-900">Manual Mobile Banking (Send Money Checkout)</h3>
                <p class="text-stone-600 mt-1">Toggle individual manual MFS options on the student checkout page and set the receiving personal/merchant number.</p>
            </div>

            <div class="grid md:grid-cols-3 gap-4">
                {{-- bKash --}}
                <div class="rounded-2xl border border-pink-200/70 bg-pink-50/40 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-sm text-pink-800">bKash</div>
                            <div class="text-[11px] text-stone-600">Manual Send Money</div>
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="hidden" name="bkash_enabled" value="0">
                            <input type="checkbox" name="bkash_enabled" value="1" @checked(($settings['bkash_enabled'] ?? '1') === '1') @disabled(!$canUpdate) class="h-4 w-4 rounded border-stone-300 text-pink-600 focus:ring-pink-500">
                            <span class="font-semibold text-stone-800">Enabled</span>
                        </label>
                    </div>
                    <div>
                        <label class="block font-medium text-stone-700 mb-1">bKash Number</label>
                        <input type="text" name="bkash_number" value="{{ old('bkash_number', $settings['bkash_number'] ?? '') }}" @disabled(!$canUpdate) placeholder="01XXXXXXXXX" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2">
                    </div>
                </div>

                {{-- Nagad --}}
                <div class="rounded-2xl border border-orange-200/70 bg-orange-50/40 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-sm text-orange-800">Nagad</div>
                            <div class="text-[11px] text-stone-600">Manual Send Money</div>
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="hidden" name="nagad_enabled" value="0">
                            <input type="checkbox" name="nagad_enabled" value="1" @checked(($settings['nagad_enabled'] ?? '1') === '1') @disabled(!$canUpdate) class="h-4 w-4 rounded border-stone-300 text-orange-600 focus:ring-orange-500">
                            <span class="font-semibold text-stone-800">Enabled</span>
                        </label>
                    </div>
                    <div>
                        <label class="block font-medium text-stone-700 mb-1">Nagad Number</label>
                        <input type="text" name="nagad_number" value="{{ old('nagad_number', $settings['nagad_number'] ?? '') }}" @disabled(!$canUpdate) placeholder="01XXXXXXXXX" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2">
                    </div>
                </div>

                {{-- Rocket --}}
                <div class="rounded-2xl border border-purple-200/70 bg-purple-50/40 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-sm text-purple-800">Rocket</div>
                            <div class="text-[11px] text-stone-600">Manual Send Money</div>
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="hidden" name="rocket_enabled" value="0">
                            <input type="checkbox" name="rocket_enabled" value="1" @checked(($settings['rocket_enabled'] ?? '1') === '1') @disabled(!$canUpdate) class="h-4 w-4 rounded border-stone-300 text-purple-600 focus:ring-purple-500">
                            <span class="font-semibold text-stone-800">Enabled</span>
                        </label>
                    </div>
                    <div>
                        <label class="block font-medium text-stone-700 mb-1">Rocket Number</label>
                        <input type="text" name="rocket_number" value="{{ old('rocket_number', $settings['rocket_number'] ?? '') }}" @disabled(!$canUpdate) placeholder="01XXXXXXXXX" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2">
                    </div>
                </div>
            </div>
        </div>

        {{-- Admin Offline Payment Channels --}}
        <div class="rounded-3xl border border-white/60 bg-white/75 backdrop-blur-xl shadow-sm p-6 space-y-4">
            <div class="pb-3 border-b border-stone-200/70">
                <h3 class="text-base font-semibold text-stone-900">Admin Offline Payment Recording</h3>
                <p class="text-stone-600 mt-1">Control whether staff can record offline Cash and Bank Transfer receipts in Sales &amp; Finance.</p>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <label class="flex items-center justify-between rounded-2xl border border-stone-200 bg-white/80 p-4 cursor-pointer">
                    <div>
                        <div class="font-semibold text-stone-900">Offline Cash Payments</div>
                        <div class="text-[11px] text-stone-500">Allow recording academy counter cash receipts</div>
                    </div>
                    <input type="hidden" name="offline_cash_enabled" value="0">
                    <input type="checkbox" name="offline_cash_enabled" value="1" @checked(($settings['offline_cash_enabled'] ?? '1') === '1') @disabled(!$canUpdate) class="h-4 w-4 rounded border-stone-300 text-amber-700 focus:ring-amber-600">
                </label>

                <label class="flex items-center justify-between rounded-2xl border border-stone-200 bg-white/80 p-4 cursor-pointer">
                    <div>
                        <div class="font-semibold text-stone-900">Offline Bank Transfers</div>
                        <div class="text-[11px] text-stone-500">Allow recording direct bank deposit / EFT references</div>
                    </div>
                    <input type="hidden" name="offline_bank_enabled" value="0">
                    <input type="checkbox" name="offline_bank_enabled" value="1" @checked(($settings['offline_bank_enabled'] ?? '1') === '1') @disabled(!$canUpdate) class="h-4 w-4 rounded border-stone-300 text-amber-700 focus:ring-amber-600">
                </label>
            </div>
        </div>

        @if($canUpdate)
            <div class="flex justify-end">
                <button type="submit" style="background-color:#92400e;color:#ffffff;" class="px-6 py-2.5 rounded-2xl bg-amber-800 hover:bg-amber-900 text-white font-semibold shadow-md cursor-pointer transition">
                    Save Payment Settings
                </button>
            </div>
        @endif
    </form>
</div>
@endsection
