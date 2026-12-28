@extends('layouts.admin')
@section('title', $order->order_number)
@section('heading', 'Order Details: ' . $order->order_number)

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="space-y-6 text-xs">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <span class="text-stone-500">Placed {{ $order->created_at->format('d M Y, H:i') }} · Status: <strong class="text-stone-900">{{ ucfirst($order->status) }}</strong></span>
            @if(auth()->user()->hasAnyPermission('payments.verify|orders.manage'))
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="inline-flex items-center gap-1.5">
                    @csrf
                    <select name="status" class="border border-stone-300 bg-white rounded px-2.5 py-1 text-xs text-stone-800 focus:outline-none focus:border-[#A8844A]">
                        @foreach(['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded', 'cancelled' => 'Cancelled'] as $val => $label)
                            <option value="{{ $val }}" @selected($order->status === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" title="Update status" aria-label="Update status"
                            class="inline-flex items-center justify-center p-1.5 rounded bg-stone-900 text-white hover:bg-stone-700 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </button>
                </form>
            @endif
        </div>
        <div class="flex items-center gap-3">
            @if(auth()->user()->hasAnyPermission('payments.verify|orders.manage'))
                <form method="POST" action="{{ route('admin.orders.destroy', $order) }}"
                      onsubmit="return confirm('Delete order {{ $order->order_number }} and its related enrollments/payments?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" title="Delete order" aria-label="Delete order"
                            class="inline-flex items-center justify-center p-1.5 rounded border border-rose-300 text-rose-700 hover:bg-rose-50 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6h12zM10 11v6M14 11v6"/></svg>
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.orders.index') }}" class="text-amber-700 font-semibold hover:underline">&larr; Back to Orders</a>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-2">
            <h2 class="font-semibold text-base text-stone-900">Student Information</h2>
            <div><strong>Name:</strong> {{ $order->student_name }}</div>
            <div><strong>Email:</strong> {{ $order->student_email }}</div>
            <div><strong>Phone:</strong> {{ $order->student_phone }}</div>
            <div><strong>Address:</strong> {{ $order->billing_address ?: '—' }}</div>
            @if($order->user)
                <a href="{{ route('admin.students.show', $order->user) }}" class="inline-block mt-2 text-amber-700 font-semibold hover:underline">View 360° Student Profile &rarr;</a>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-2">
            <h2 class="font-semibold text-base text-stone-900">Purchased Items &amp; Breakdown</h2>
            @foreach($order->items as $item)
                <div class="flex justify-between py-1 border-b border-stone-100">
                    <span>{{ $item->title }} &times; {{ $item->quantity }}</span>
                    <span>{{ $currency }}{{ number_format($item->price * $item->quantity) }}</span>
                </div>
            @endforeach
            <div class="flex justify-between pt-1"><span>Subtotal</span><span>{{ $currency }}{{ number_format($order->subtotal) }}</span></div>
            <div class="flex justify-between text-emerald-700"><span>Discount {{ $order->coupon ? "({$order->coupon->code})" : '' }}</span><span>-{{ $currency }}{{ number_format($order->discount_amount) }}</span></div>
            <div class="flex justify-between font-bold text-sm pt-1 border-t border-stone-200"><span>Total</span><span>{{ $currency }}{{ number_format($order->total_amount) }}</span></div>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-2">
            <h2 class="font-semibold text-base text-stone-900">Enrollment Status</h2>
            @forelse($order->enrollments as $enr)
                <div class="py-1.5 border-b border-stone-100 flex justify-between">
                    <span>{{ $enr->course?->title }}</span>
                    <strong>{{ ucfirst($enr->status) }}</strong>
                </div>
            @empty
                <div class="text-stone-500">No enrollments activated for this order yet.</div>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
        <h2 class="font-semibold text-base text-stone-900">Payment Transactions &amp; Refund History</h2>
        @foreach($order->payments as $p)
            <div class="p-3 rounded-xl bg-stone-50 border border-stone-200 space-y-1">
                <div class="flex flex-wrap justify-between gap-2">
                    <span class="font-mono font-bold">{{ $p->transaction_reference }} ({{ strtoupper($p->gateway) }} {{ $p->is_offline ? '· Offline' : '' }})</span>
                    <span>Amount: <strong>{{ $currency }}{{ number_format($p->amount) }}</strong> · Status: <strong>{{ ucfirst($p->status) }}</strong> · Reconciliation: <strong>{{ ucfirst($p->reconciliation_status) }}</strong></span>
                </div>
                @foreach($p->refunds as $r)
                    <div class="text-rose-800 pt-1">
                        Refund #{{ $r->id }}: {{ $currency }}{{ number_format($r->amount) }} ({{ ucfirst(str_replace('_', ' ', $r->status)) }}) — {{ $r->reason }}
                        @if($r->gateway_refund_reference) · Ref: {{ $r->gateway_refund_reference }} @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
@endsection
