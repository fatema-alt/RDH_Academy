@extends('layouts.admin')

@section('title', 'Coupons & Discounts')
@section('heading', 'Coupons & Discount Codes')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="space-y-6">
    {{-- KPI Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58]">Total Coupons</div>
            <div class="text-2xl font-bold text-[#2B2118]">{{ $summary['total'] }}</div>
            <div class="text-[11px] text-[#7B6B58]">Configured promo codes</div>
        </div>
        <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58]">Active Coupons</div>
            <div class="text-2xl font-bold text-emerald-700">{{ $summary['active'] }}</div>
            <div class="text-[11px] text-[#7B6B58]">Currently redeemable</div>
        </div>
        <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58]">Total Redemptions</div>
            <div class="text-2xl font-bold text-[#A8844A]">{{ $summary['total_uses'] }}</div>
            <div class="text-[11px] text-[#7B6B58]">Orders with coupon</div>
        </div>
        <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58]">Expired</div>
            <div class="text-2xl font-bold text-rose-700">{{ $summary['expired'] }}</div>
            <div class="text-[11px] text-[#7B6B58]">Past valid-until date</div>
        </div>
    </div>

    {{-- Create Coupon Form --}}
    <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-5 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-serif text-xl font-medium text-[#2B2118]">Create New Coupon</h2>
            <span class="text-[11px] text-[#7B6B58]">Codes are automatically uppercased (letters, numbers, dashes, underscores)</span>
        </div>

        <form method="POST" action="{{ route('admin.coupons.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            @csrf
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58] mb-1">Coupon Code *</label>
                <input type="text" name="code" value="{{ old('code') }}" required placeholder="e.g. RDH20"
                       class="w-full rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2 uppercase text-[#2B2118]">
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58] mb-1">Discount Type *</label>
                <select name="type" class="w-full rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2 text-[#2B2118]">
                    <option value="percentage" @selected(old('type', 'percentage') === 'percentage')>Percentage (%)</option>
                    <option value="fixed" @selected(old('type') === 'fixed')>Fixed Amount ({{ $currency }})</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58] mb-1">Discount Value *</label>
                <input type="number" step="0.01" min="0.01" name="value" value="{{ old('value') }}" required placeholder="e.g. 10 or 500"
                       class="w-full rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2 text-[#2B2118]">
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58] mb-1">Min Order ({{ $currency }})</label>
                <input type="number" step="0.01" min="0" name="min_order_amount" value="{{ old('min_order_amount', 0) }}"
                       class="w-full rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2 text-[#2B2118]">
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58] mb-1">Max Uses</label>
                <input type="number" min="1" name="max_uses" value="{{ old('max_uses') }}" placeholder="Unlimited"
                       class="w-full rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2 text-[#2B2118]">
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58] mb-1">Valid From</label>
                <input type="datetime-local" name="valid_from" value="{{ old('valid_from') }}"
                       class="w-full rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2 text-[#2B2118]">
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58] mb-1">Valid Until</label>
                <input type="datetime-local" name="valid_until" value="{{ old('valid_until') }}"
                       class="w-full rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2 text-[#2B2118]">
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58] mb-1">Course Restrictions (Optional — leave unselected for all courses)</label>
                <select name="course_ids[]" multiple class="w-full rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-1.5 text-[#2B2118] h-16">
                    @foreach($courses ?? [] as $course)
                        <option value="{{ $course->id }}">{{ $course->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end justify-between gap-3">
                <label class="inline-flex items-center gap-2 py-2 text-xs font-medium text-[#2B2118] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-[#E3D2B4] text-[#A8844A]">
                    Active
                </label>
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#A8844A] text-white font-semibold hover:bg-[#8f6e3a] transition cursor-pointer">
                    Add Coupon
                </button>
            </div>
        </form>
    </div>

    {{-- Filters --}}
    <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.coupons.index') }}" class="flex flex-wrap items-center gap-2 flex-1">
            <select name="status" class="rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2 text-xs text-[#2B2118]">
                <option value="all" @selected($status === 'all')>All Coupons</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                <option value="expired" @selected($status === 'expired')>Expired</option>
            </select>
            <input type="text" name="q" value="{{ $search }}" placeholder="Search coupon code..."
                   class="w-full sm:w-64 rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2 text-xs text-[#2B2118]">
            <button class="px-4 py-2 rounded-xl bg-[#A8844A] text-white text-xs font-medium hover:bg-[#8f6e3a] cursor-pointer">Filter</button>
            @if($status !== 'all' || $search !== '')
                <a href="{{ route('admin.coupons.index') }}" class="px-3 py-2 text-xs text-[#7B6B58] hover:text-[#2B2118]">Reset</a>
            @endif
        </form>
    </div>

    {{-- Coupons Table --}}
    <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F0E5D1]/70 border-b border-[#E3D2B4] text-[11px] uppercase tracking-wider text-[#7B6B58]">
                    <tr>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Discount</th>
                        <th class="px-4 py-3">Min Order</th>
                        <th class="px-4 py-3">Usage</th>
                        <th class="px-4 py-3">Validity Window</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E3D2B4]/70">
                    @forelse($coupons as $coupon)
                        @php($isExpired = $coupon->valid_until && $coupon->valid_until->isPast())
                        @php($isMaxed = $coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses)
                        <tr class="align-top hover:bg-[#FBF7F0]/60">
                            <td class="px-4 py-3">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-[#F0E5D1] text-[#2B2118] font-mono font-bold tracking-wider">
                                    {{ $coupon->code }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-semibold text-[#A8844A]">
                                @if($coupon->type === 'percentage')
                                    {{ rtrim(rtrim(number_format((float) $coupon->value, 2), '0'), '.') }}% OFF
                                @else
                                    {{ $currency }}{{ number_format((float) $coupon->value) }} OFF
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[#2B2118]">
                                {{ (float) $coupon->min_order_amount > 0 ? $currency . number_format((float) $coupon->min_order_amount) : 'None' }}
                            </td>
                            <td class="px-4 py-3 text-[#2B2118]">
                                {{ $coupon->used_count }} / {{ $coupon->max_uses ?? '∞' }}
                            </td>
                            <td class="px-4 py-3 text-[#7B6B58] space-y-0.5">
                                <div>From: <span class="text-[#2B2118]">{{ $coupon->valid_from ? $coupon->valid_from->format('M d, Y H:i') : 'Immediate' }}</span></div>
                                <div>Until: <span class="text-[#2B2118]">{{ $coupon->valid_until ? $coupon->valid_until->format('M d, Y H:i') : 'No expiry' }}</span></div>
                            </td>
                            <td class="px-4 py-3">
                                @if(!$coupon->is_active)
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-medium bg-stone-200 text-stone-700">Inactive</span>
                                @elseif($isExpired)
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-medium bg-rose-100 text-rose-800">Expired</span>
                                @elseif($isMaxed)
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-100 text-amber-800">Limit Reached</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-100 text-emerald-800">Active</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('admin.coupons.toggle', $coupon) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-[#E3D2B4] text-[#2B2118] hover:border-[#A8844A] transition cursor-pointer">
                                            {{ $coupon->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                    <button type="button"
                                            onclick="document.getElementById('edit-coupon-{{ $coupon->id }}').classList.toggle('hidden')"
                                            class="px-2.5 py-1 rounded-lg border border-[#A8844A] text-[#A8844A] hover:bg-[#A8844A] hover:text-white transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 3.487a2.1 2.1 0 1 1 2.97 2.97L7.5 18.79l-4 1 1-4 12.362-12.303z"/></svg>
                                    </button>
                                    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}"
                                          onsubmit="return confirm('Delete coupon {{ $coupon->code }}? Existing orders will retain their recorded discount.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete" aria-label="Delete" class="inline-flex items-center justify-center p-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6h12zM10 11v6M14 11v6"/></svg>
                                        </button>
                                    </form>
                                </div>

                                {{-- Inline Edit Form --}}
                                <div id="edit-coupon-{{ $coupon->id }}" class="hidden pt-2 border-t border-[#E3D2B4]/70">
                                    <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-2 min-w-[280px]">
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <label class="block text-[10px] uppercase text-[#7B6B58]">Code</label>
                                            <input type="text" name="code" value="{{ $coupon->code }}" required class="w-full rounded-lg border border-[#E3D2B4] bg-[#FBF7F0] px-2 py-1 uppercase">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] uppercase text-[#7B6B58]">Type</label>
                                            <select name="type" class="w-full rounded-lg border border-[#E3D2B4] bg-[#FBF7F0] px-2 py-1">
                                                <option value="percentage" @selected($coupon->type === 'percentage')>Percentage (%)</option>
                                                <option value="fixed" @selected($coupon->type === 'fixed')>Fixed ({{ $currency }})</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] uppercase text-[#7B6B58]">Value</label>
                                            <input type="number" step="0.01" min="0.01" name="value" value="{{ $coupon->value }}" required class="w-full rounded-lg border border-[#E3D2B4] bg-[#FBF7F0] px-2 py-1">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] uppercase text-[#7B6B58]">Min Order</label>
                                            <input type="number" step="0.01" min="0" name="min_order_amount" value="{{ $coupon->min_order_amount }}" class="w-full rounded-lg border border-[#E3D2B4] bg-[#FBF7F0] px-2 py-1">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] uppercase text-[#7B6B58]">Max Uses</label>
                                            <input type="number" min="1" name="max_uses" value="{{ $coupon->max_uses }}" placeholder="Unlimited" class="w-full rounded-lg border border-[#E3D2B4] bg-[#FBF7F0] px-2 py-1">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] uppercase text-[#7B6B58]">Valid From</label>
                                            <input type="datetime-local" name="valid_from" value="{{ $coupon->valid_from?->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border border-[#E3D2B4] bg-[#FBF7F0] px-2 py-1">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] uppercase text-[#7B6B58]">Valid Until</label>
                                            <input type="datetime-local" name="valid_until" value="{{ $coupon->valid_until?->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border border-[#E3D2B4] bg-[#FBF7F0] px-2 py-1">
                                        </div>
                                        <div class="flex items-end justify-between gap-2">
                                            <label class="inline-flex items-center gap-1.5 text-[11px] cursor-pointer">
                                                <input type="checkbox" name="is_active" value="1" @checked($coupon->is_active) class="rounded border-[#E3D2B4] text-[#A8844A]">
                                                Active
                                            </label>
                                            <button type="submit" class="px-3 py-1 rounded-lg bg-[#A8844A] text-white font-medium hover:bg-[#8f6e3a] cursor-pointer">Save</button>
                                        </div>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-[#7B6B58]">No coupons found. Create your first coupon above.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($coupons->hasPages())
            <div class="px-4 py-3 border-t border-[#E3D2B4]">
                {{ $coupons->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
