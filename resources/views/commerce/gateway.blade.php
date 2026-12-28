@extends('layouts.app')

@section('title', __('Payment Gateway Verification — RDH Academy'))

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $paidSig = hash_hmac('sha256', $payment->transaction_reference . '|' . $payment->amount . '|paid', config('app.key'));
    $failSig = hash_hmac('sha256', $payment->transaction_reference . '|' . $payment->amount . '|failed', config('app.key'));
@endphp

<div class="max-w-lg mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-stone-200 p-8 space-y-5">
        <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-semibold">{{ __('Server-Verified Gateway Sandbox') }}</span>
        <h1 class="font-serif text-2xl font-bold">{{ __('Authorize Payment') }}</h1>
        <div class="text-sm space-y-1 text-stone-600">
            <div><strong>{{ __('Order') }}:</strong> {{ $payment->order->order_number }}</div>
            <div><strong>{{ __('Transaction Ref') }}:</strong> <code>{{ $payment->transaction_reference }}</code></div>
            <div><strong>{{ __('Amount') }}:</strong> <span class="text-lg font-bold text-amber-700">{{ $currency }}{{ number_format($payment->amount) }}</span></div>
        </div>

        <div class="grid grid-cols-2 gap-3 pt-2">
            <form method="POST" action="{{ route('payment.callback') }}">
                @csrf
                <input type="hidden" name="transaction_reference" value="{{ $payment->transaction_reference }}">
                <input type="hidden" name="idempotency_key" value="{{ $payment->idempotency_key }}">
                <input type="hidden" name="gateway_status" value="paid">
                <input type="hidden" name="signature" value="{{ $paidSig }}">
                <button class="w-full py-3 rounded-xl bg-emerald-700 text-white font-semibold text-sm hover:bg-emerald-600">
                    {{ __('Simulate Success Callback') }}
                </button>
            </form>

            <form method="POST" action="{{ route('payment.callback') }}">
                @csrf
                <input type="hidden" name="transaction_reference" value="{{ $payment->transaction_reference }}">
                <input type="hidden" name="idempotency_key" value="{{ $payment->idempotency_key }}">
                <input type="hidden" name="gateway_status" value="failed">
                <input type="hidden" name="signature" value="{{ $failSig }}">
                <button class="w-full py-3 rounded-xl bg-rose-700 text-white font-semibold text-sm hover:bg-rose-600">
                    {{ __('Simulate Failed Callback') }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
