@extends('layouts.admin')

@section('title', 'Abandoned Carts')
@section('heading', 'Abandoned Carts & Checkout Leads')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="space-y-6">
    {{-- KPI Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58]">Abandoned Carts</div>
            <div class="text-2xl font-bold text-[#2B2118]">{{ $summary['abandoned'] }}</div>
            <div class="text-[11px] text-[#7B6B58]">Awaiting follow-up</div>
        </div>
        <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58]">With Contact Info</div>
            <div class="text-2xl font-bold text-[#A8844A]">{{ $summary['with_contact'] }}</div>
            <div class="text-[11px] text-[#7B6B58]">Extracted phone or email</div>
        </div>
        <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58]">Recovered Orders</div>
            <div class="text-2xl font-bold text-emerald-700">{{ $summary['recovered'] }}</div>
            <div class="text-[11px] text-[#7B6B58]">Converted to enrollment</div>
        </div>
        <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#7B6B58]">Potential Revenue</div>
            <div class="text-2xl font-bold text-[#A8844A]">{{ $currency }}{{ number_format($summary['potential_value']) }}</div>
            <div class="text-[11px] text-[#7B6B58]">Abandoned + contacted</div>
        </div>
    </div>

    {{-- Filters & Export --}}
    <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] p-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.abandoned-carts.index') }}" class="flex flex-wrap items-center gap-2 flex-1">
            <select name="status" class="rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2 text-xs text-[#2B2118]">
                <option value="all" @selected($status === 'all')>All Statuses</option>
                <option value="abandoned" @selected($status === 'abandoned')>Abandoned</option>
                <option value="contacted" @selected($status === 'contacted')>Contacted</option>
                <option value="recovered" @selected($status === 'recovered')>Recovered</option>
                <option value="archived" @selected($status === 'archived')>Archived</option>
            </select>
            <input type="text" name="q" value="{{ $search }}" placeholder="Search name, email, phone, sender, TrxID..."
                   class="w-full sm:w-72 rounded-xl border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2 text-xs text-[#2B2118]">
            <button class="px-4 py-2 rounded-xl bg-[#A8844A] text-white text-xs font-medium hover:bg-[#8f6e3a] cursor-pointer">Filter</button>
            @if($status !== 'all' || $search !== '')
                <a href="{{ route('admin.abandoned-carts.index') }}" class="px-3 py-2 text-xs text-[#7B6B58] hover:text-[#2B2118]">Reset</a>
            @endif
        </form>
        <a href="{{ route('admin.abandoned-carts.export', ['status' => $status]) }}"
           class="px-4 py-2 rounded-xl border border-[#A8844A] text-[#A8844A] text-xs font-semibold hover:bg-[#A8844A] hover:text-white transition">
            Export CSV
        </a>
    </div>

    {{-- Table --}}
    <div class="bg-[#FFFDF9] rounded-2xl border border-[#E3D2B4] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F0E5D1]/70 border-b border-[#E3D2B4] text-[11px] uppercase tracking-wider text-[#7B6B58]">
                    <tr>
                        <th class="px-4 py-3">Extracted Customer Data</th>
                        <th class="px-4 py-3">Cart Items &amp; Total</th>
                        <th class="px-4 py-3">Payment Draft</th>
                        <th class="px-4 py-3">Activity</th>
                        <th class="px-4 py-3">Status &amp; Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E3D2B4]/70">
                    @forelse($abandonedCarts as $cart)
                        <tr class="align-top hover:bg-[#FBF7F0]/60">
                            <td class="px-4 py-3 space-y-1">
                                <div class="font-semibold text-[#2B2118]">{{ $cart->student_name ?: 'Guest Visitor' }}</div>
                                @if($cart->student_phone)
                                    <div class="text-[#2B2118]">
                                        Phone: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $cart->student_phone) }}" class="text-[#A8844A] hover:underline">{{ $cart->student_phone }}</a>
                                    </div>
                                @endif
                                @if($cart->student_email)
                                    <div class="text-[#7B6B58]">Email: {{ $cart->student_email }}</div>
                                @endif
                                @if($cart->billing_address)
                                    <div class="text-[#7B6B58] max-w-xs break-words">Address: {{ $cart->billing_address }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 space-y-1">
                                @foreach(($cart->cart_items ?? []) as $item)
                                    <div class="text-[#2B2118]">
                                        {{ $item['title'] ?? 'Course' }}
                                        <span class="text-[#7B6B58]">({{ $currency }}{{ number_format((float) ($item['price'] ?? 0)) }} &times; {{ $item['quantity'] ?? 1 }})</span>
                                    </div>
                                @endforeach
                                <div class="font-bold text-[#A8844A] pt-0.5">Total: {{ $currency }}{{ number_format((float) $cart->cart_total) }}</div>
                                @if($cart->coupon_code)
                                    <div class="text-[11px] text-emerald-700">Coupon: {{ $cart->coupon_code }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 space-y-1 text-[#7B6B58]">
                                @if($cart->payment_method)
                                    <div>Method: <span class="uppercase font-medium text-[#2B2118]">{{ $cart->payment_method }}</span></div>
                                @endif
                                @if($cart->sender_number)
                                    <div>Sender: <span class="text-[#2B2118]">{{ $cart->sender_number }}</span></div>
                                @endif
                                @if($cart->transaction_reference)
                                    <div>TrxID: <span class="font-mono text-[#2B2118]">{{ $cart->transaction_reference }}</span></div>
                                @endif
                                @if(!$cart->payment_method && !$cart->sender_number && !$cart->transaction_reference)
                                    <span>—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[#7B6B58] whitespace-nowrap">
                                <div>{{ $cart->last_activity_at?->diffForHumans() ?? $cart->updated_at->diffForHumans() }}</div>
                                <div class="text-[10px]">{{ $cart->last_activity_at?->format('d M Y, h:i A') ?? $cart->updated_at->format('d M Y, h:i A') }}</div>
                            </td>
                            <td class="px-4 py-3 space-y-2">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-medium
                                    {{ $cart->status === 'recovered' ? 'bg-emerald-100 text-emerald-800' : ($cart->status === 'contacted' ? 'bg-[#F0E5D1] text-[#A8844A]' : ($cart->status === 'archived' ? 'bg-stone-200 text-[#7B6B58]' : 'bg-rose-100 text-rose-800')) }}">
                                    {{ ucfirst($cart->status) }}
                                </span>
                                @if($cart->recoveredOrder)
                                    <div class="text-[11px] text-emerald-700">Order: {{ $cart->recoveredOrder->order_number }}</div>
                                @endif
                                <form method="POST" action="{{ route('admin.abandoned-carts.status', $cart) }}" class="flex items-center gap-1">
                                    @csrf
                                    <select name="status" onchange="this.form.submit()" class="rounded-lg border border-[#E3D2B4] bg-[#FBF7F0] px-2 py-1 text-[11px] text-[#2B2118]">
                                        <option value="abandoned" @selected($cart->status === 'abandoned')>Abandoned</option>
                                        <option value="contacted" @selected($cart->status === 'contacted')>Contacted</option>
                                        <option value="recovered" @selected($cart->status === 'recovered')>Recovered</option>
                                        <option value="archived" @selected($cart->status === 'archived')>Archived</option>
                                    </select>
                                </form>
                                <form method="POST" action="{{ route('admin.abandoned-carts.destroy', $cart) }}" onsubmit="return window.rdhConfirmForm(event, 'Delete this abandoned cart record?')">
                                    @csrf @method('DELETE')
                                    <button title="Delete" aria-label="Delete" class="inline-flex items-center justify-center p-1 rounded border border-rose-200 text-rose-700 hover:bg-rose-50 cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6h12zM10 11v6M14 11v6"/></svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-[#7B6B58]">No abandoned carts captured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($abandonedCarts->hasPages())
            <div class="px-4 py-3 border-t border-[#E3D2B4]">
                {{ $abandonedCarts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
