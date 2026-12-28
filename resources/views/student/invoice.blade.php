@extends('layouts.portal')

@section('title', __('Invoice') . ' ' . $order->order_number)

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="bg-[#0c0a09] min-h-[75vh] py-10">
<div class="max-w-3xl mx-auto px-4">
    <div class="bg-white rounded-2xl border border-amber-500/30 p-8 space-y-6 shadow-2xl">
        <div class="flex justify-between items-start border-b border-stone-200 pb-4">
            <div class="flex items-center gap-3">
                <div class="bg-stone-950 rounded-lg p-2">
                    <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-10 w-auto object-contain">
                </div>
                <div>
                    <h1 class="font-serif text-xl font-bold text-stone-900">RDH Academy of Beautification</h1>
                    <p class="text-xs text-stone-500">{{ __('Official Payment Receipt / Invoice') }}</p>
                </div>
            </div>
            <div class="text-right text-xs">
                <div class="font-mono font-bold text-sm">{{ $order->order_number }}</div>
                <div>{{ __('Date') }}: {{ $order->created_at->format('d M Y, H:i') }}</div>
                <div>{{ __('Status') }}: <strong class="uppercase">{{ __(ucfirst($order->status)) }}</strong></div>
            </div>
        </div>

        <div class="text-sm space-y-1">
            <div><strong>{{ __('Billed To') }}:</strong> {{ $order->student_name }}</div>
            <div><strong>{{ __('Email') }}:</strong> {{ $order->student_email }} • <strong>{{ __('Phone') }}:</strong> {{ $order->student_phone }}</div>
            <div><strong>{{ __('Address') }}:</strong> {{ $order->billing_address }}</div>
        </div>

        <table class="w-full text-sm border-t border-b border-stone-200">
            <thead>
                <tr class="text-left text-xs text-stone-500 border-b border-stone-200">
                    <th class="py-2">{{ __('Item') }}</th>
                    <th class="py-2 text-right">{{ __('Amount') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr class="border-b border-stone-100">
                        <td class="py-2.5">{{ $item->title }}</td>
                        <td class="py-2.5 text-right">{{ $currency }}{{ number_format($item->price) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="text-sm space-y-1 text-right">
            <div>{{ __('Subtotal') }}: {{ $currency }}{{ number_format($order->subtotal) }}</div>
            <div>{{ __('Discount') }}: -{{ $currency }}{{ number_format($order->discount_amount) }}</div>
            <div class="text-lg font-bold text-amber-700">{{ __('Total Paid') }}: {{ $currency }}{{ number_format($order->total_amount) }}</div>
        </div>
    </div>
</div>
</div>
@endsection
