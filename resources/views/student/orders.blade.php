@extends('layouts.portal')

@section('title', __('Order History — RDH Academy'))

@section('content')
@php $currency = \App\Models\Setting::getValue('currency_symbol', '৳'); @endphp

<div class="rdh-marble-bg min-h-[78vh] py-10">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#A8844A] block mb-1">{{ __('Billing') }}</span>
                <h1 class="font-serif text-[clamp(28px,4vw,42px)] font-medium text-[#2B2118]">{{ __('Order History & Invoices') }}</h1>
            </div>
            <a href="{{ route('student.dashboard') }}" class="rdh-btn-gold">
                {{ __('Go to Dashboard') }} &rarr;
            </a>
        </div>

        <div class="bg-[#FFFDF9] border border-[#E3D2B4] overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F0E5D1] border-b border-[#E3D2B4] text-[11px] tracking-[0.14em] uppercase text-[#2B2118]">
                    <tr>
                        <th class="px-4 py-3.5 font-medium">{{ __('Order ID') }}</th>
                        <th class="px-4 py-3.5 font-medium">{{ __('Courses') }}</th>
                        <th class="px-4 py-3.5 font-medium">{{ __('Total') }}</th>
                        <th class="px-4 py-3.5 font-medium">{{ __('Status') }}</th>
                        <th class="px-4 py-3.5 font-medium">{{ __('Date') }}</th>
                        <th class="px-4 py-3.5 text-right font-medium">{{ __('Invoice') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E3D2B4]">
                    @forelse($orders as $order)
                        <tr>
                            <td class="px-4 py-3.5 font-mono text-xs font-medium text-[#A8844A]">{{ $order->order_number }}</td>
                            <td class="px-4 py-3.5 text-[#2B2118]">{{ $order->items->pluck('title')->join(', ') }}</td>
                            <td class="px-4 py-3.5 font-medium text-[#2B2118]">{{ $currency }}{{ number_format($order->total_amount) }}</td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $order->status === 'paid' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($order->status === 'pending' ? 'bg-[#F0E5D1] text-[#2B2118] border border-[#A8844A]/40' : 'bg-rose-50 text-rose-800 border border-rose-200') }}">
                                    {{ __(ucfirst($order->status)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#7B6B58]">{{ $order->created_at->format('d M Y') }}</td>
                            <td class="px-4 py-3.5 text-right space-x-3">
                                @if($order->status === 'pending' && $order->payment_method === 'eps')
                                    <form method="POST" action="{{ route('student.orders.verify-eps', $order) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-full bg-[#A8844A] text-white text-[11px] font-medium uppercase tracking-[0.08em] hover:bg-[#8f6e3a] transition cursor-pointer">
                                            {{ __('Verify EPS') }}
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('student.invoice', $order) }}" class="text-xs font-medium uppercase tracking-[0.1em] text-[#A8844A] hover:underline">{{ __('View Receipt') }} &rarr;</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-[#7B6B58]">{{ __('No orders yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    </div>
</div>
@endsection
