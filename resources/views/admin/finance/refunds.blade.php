@extends('layouts.admin')
@section('title', 'Refund Management')
@section('heading', 'Refund Requests & Manual Gateway Refunds')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="space-y-6 text-xs">
    <div class="bg-amber-50 border border-amber-500/40 rounded-2xl p-4 text-amber-900">
        <strong>Manual Refund Notice:</strong> EPS and mobile financial services (bKash, Nagad, Rocket) do not execute automated API refunds from this panel. Complete the external refund in your merchant portal first, then record the gateway refund reference when approving below.
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Order &amp; Payment</th>
                    <th class="px-4 py-3">Amount &amp; Reason</th>
                    <th class="px-4 py-3">Initiated By</th>
                    <th class="px-4 py-3">Approved By</th>
                    <th class="px-4 py-3">Status &amp; Gateway Ref</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($refunds as $r)
                    <tr>
                        <td class="px-4 py-3">
                            @if($r->order)<a href="{{ route('admin.orders.show', $r->order) }}" class="font-mono font-bold text-amber-700 hover:underline">{{ $r->order->order_number }}</a>@endif
                            <div class="text-stone-500">{{ $r->payment?->transaction_reference }}</div>
                        </td>
                        <td class="px-4 py-3"><strong>{{ $currency }}{{ number_format($r->amount) }}</strong><div class="text-stone-500">{{ $r->reason }}</div></td>
                        <td class="px-4 py-3">{{ $r->initiator?->name ?? 'Admin' }}</td>
                        <td class="px-4 py-3">{{ $r->approver?->name ?? 'Pending' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $r->status === 'processed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ ucfirst(str_replace('_', ' ', $r->status)) }}
                            </span>
                            @if($r->gateway_refund_reference)<div class="font-mono mt-1">Ref: {{ $r->gateway_refund_reference }}</div>@endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-1.5">
                            @if($r->status === 'pending_approval' && auth()->user()->hasAnyPermission('payments.refund.approve|orders.manage'))
                                <form method="POST" action="{{ route('admin.refunds.approve', $r) }}" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="gateway_refund_reference" placeholder="Manual Gateway Ref" class="rounded-lg border px-2 py-1 w-36">
                                    <button class="px-2.5 py-1 rounded-lg bg-rose-700 text-white font-semibold cursor-pointer">Approve &amp; Revoke</button>
                                </form>
                            @endif
                            @if(auth()->user()->hasAnyPermission('payments.refund.approve|orders.manage'))
                                <form method="POST" action="{{ route('admin.finance.refunds.destroy', $r) }}" class="inline"
                                      onsubmit="return confirm('Delete refund record #{{ $r->id }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Delete refund" aria-label="Delete refund"
                                            class="inline-flex items-center justify-center p-1.5 rounded-lg border border-rose-300 text-rose-700 hover:bg-rose-50 cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6h12zM10 11v6M14 11v6"/></svg>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">No refunds recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $refunds->links() }}
</div>
@endsection
