@extends('layouts.admin')

@section('title', 'Orders & Payments')
@section('heading', 'Order & Payment Verification')

@section('content')
@php $currency = \App\Models\Setting::getValue('currency_symbol', '৳'); @endphp

<div class="bg-white rounded-xl border border-stone-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-stone-50 border-b border-stone-200 text-xs uppercase text-stone-500">
            <tr>
                <th class="px-4 py-3">Order</th>
                <th class="px-4 py-3">Student</th>
                <th class="px-4 py-3">Total</th>
                <th class="px-4 py-3">Method &amp; Sender Details</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @foreach($orders as $order)
                @php
                    $payment = $order->payments->first();
                    $payload = $payment?->gateway_payload ?? [];
                    $sender = $payload['sender_number'] ?? null;
                    $trx = $payload['submitted_trx_id'] ?? $payment?->transaction_reference;
                @endphp
                <tr>
                    <td class="px-4 py-3 font-mono text-xs font-bold">
                        <a href="{{ route('admin.orders.show', $order) }}" class="text-amber-700 hover:underline">{{ $order->order_number }}</a>
                    </td>
                    <td class="px-4 py-3 text-xs">{{ $order->student_name }}<br><span class="text-stone-400">{{ $order->student_email }}</span></td>
                    <td class="px-4 py-3 font-semibold">{{ $currency }}{{ number_format($order->total_amount) }}</td>
                    <td class="px-4 py-3 text-xs">
                        <span class="inline-block px-2 py-0.5 rounded bg-stone-950 text-amber-400 font-semibold uppercase text-[10px]">{{ $order->payment_method }}</span>
                        @if($trx)
                            <div class="font-mono font-semibold text-stone-800 mt-1">TrxID: {{ $trx }}</div>
                        @endif
                        @if($sender)
                            <div class="text-stone-500">From: {{ $sender }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $order->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($order->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                {{ ucfirst($order->status) }}
                            </span>
                            @if(auth()->user()->hasAnyPermission('payments.verify|orders.manage'))
                                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="inline-flex items-center gap-1">
                                    @csrf
                                    <select name="status" aria-label="Change payment status"
                                            class="border border-stone-300 bg-white rounded px-2 py-1 text-xs text-stone-800 focus:outline-none focus:border-[#A8844A]">
                                        @foreach(['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded', 'cancelled' => 'Cancelled'] as $val => $label)
                                            <option value="{{ $val }}" @selected($order->status === $val)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2 py-1 rounded bg-stone-800 text-white text-[11px] font-semibold hover:bg-stone-700 cursor-pointer">
                                        Update
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3 text-right space-x-2">
                        @if($payment && $payment->status === 'pending')
                            @if($payment->gateway === 'eps')
                                @if(auth()->user()->hasAnyPermission('payments.reconcile|orders.manage'))
                                    <form method="POST" action="{{ route('admin.payments.sync-eps', $payment) }}" class="inline">
                                        @csrf
                                        <button class="px-2.5 py-1 rounded bg-[#A8844A] text-white text-xs font-semibold hover:bg-[#8f6e3a] cursor-pointer">Sync EPS (Auto)</button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-stone-500">Auto-verifies via EPS</span>
                                @endif
                            @elseif(auth()->user()->hasAnyPermission('payments.verify|orders.manage'))
                                <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" class="inline">
                                    @csrf <input type="hidden" name="status" value="paid">
                                    <button class="px-2.5 py-1 rounded bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-600 cursor-pointer">Verify &amp; Unlock</button>
                                </form>
                                <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" class="inline">
                                    @csrf <input type="hidden" name="status" value="failed">
                                    <button class="px-2.5 py-1 rounded bg-stone-200 text-stone-700 text-xs font-semibold hover:bg-stone-300 cursor-pointer">Reject</button>
                                </form>
                            @endif
                        @endif
                        @if($payment && $payment->status === 'paid')
                            @php($pendingRefund = $payment->refunds->firstWhere('status', 'pending_approval'))
                            @if($pendingRefund)
                                @if(auth()->user()->hasAnyPermission('payments.refund.approve|orders.manage'))
                                    <form method="POST" action="{{ route('admin.refunds.approve', $pendingRefund) }}" class="inline"
                                          onsubmit="return confirm('Approve refund of {{ $currency }}{{ number_format($pendingRefund->amount) }} and revoke course access?');">
                                        @csrf
                                        <button class="px-2.5 py-1 rounded bg-rose-700 text-white text-xs font-semibold cursor-pointer">Approve Refund</button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-amber-700 font-medium">Refund Pending Approval</span>
                                @endif
                            @elseif(auth()->user()->hasAnyPermission('payments.refund.approve|orders.manage'))
                                <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" class="inline"
                                      onsubmit="return confirm('Process refund of {{ $currency }}{{ number_format($payment->amount) }} and revoke course access?');">
                                    @csrf
                                    <input type="hidden" name="amount" value="{{ $payment->amount }}">
                                    <input type="hidden" name="reason" value="Admin refund">
                                    <button class="px-2.5 py-1 rounded bg-rose-700 text-white text-xs font-semibold cursor-pointer">Refund &amp; Revoke</button>
                                </form>
                            @elseif(auth()->user()->hasPermission('payments.refund.initiate'))
                                <form method="POST" action="{{ route('admin.payments.refund.initiate', $payment) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="amount" value="{{ $payment->amount }}">
                                    <input type="hidden" name="reason" value="Staff initiated refund">
                                    <button class="px-2.5 py-1 rounded bg-amber-600 text-white text-xs font-semibold cursor-pointer">Initiate Refund</button>
                                </form>
                            @endif
                        @endif
                        @if(auth()->user()->hasAnyPermission('payments.verify|orders.manage'))
                            <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" class="inline"
                                  onsubmit="return confirm('Delete order {{ $order->order_number }} and its related enrollments/payments?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded border border-rose-300 text-rose-700 text-xs font-semibold hover:bg-rose-50 cursor-pointer">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
