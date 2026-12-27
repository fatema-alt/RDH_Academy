@extends('layouts.admin')
@section('title', 'Payment Reconciliation')
@section('heading', 'Payment Reconciliation & Exception Reporting')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="space-y-6 text-xs">
    @if($exceptions->isNotEmpty())
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 space-y-2 text-rose-900">
            <div class="font-semibold text-sm">Reconciliation Exceptions Detected ({{ $exceptions->count() }})</div>
            @foreach($exceptions as $ex)
                <div>• Ref <strong>{{ $ex->transaction_reference }}</strong> — Payment {{ $currency }}{{ number_format($ex->amount) }} vs Order {{ $currency }}{{ number_format($ex->order?->total_amount ?? 0) }} ({{ $ex->reconciliation_status }})</div>
            @endforeach
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Internal / Gateway Ref</th>
                    <th class="px-4 py-3">Amount Comparison</th>
                    <th class="px-4 py-3">Status Comparison</th>
                    <th class="px-4 py-3">Reconciliation</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach($payments as $p)
                    @php($isDuplicate = in_array($p->transaction_reference, $duplicateRefs, true))
                    @php($amountMatch = $p->order && abs((float)$p->amount - (float)$p->order->total_amount) < 0.01)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-mono font-semibold">{{ $p->transaction_reference }}</div>
                            <div class="text-stone-500">EPS Trx: {{ $p->gateway_payload['eps_transaction_id'] ?? '—' }} @if($isDuplicate)<span class="text-rose-700 font-bold">(DUPLICATE)</span>@endif</div>
                        </td>
                        <td class="px-4 py-3">
                            Pay: {{ $currency }}{{ number_format($p->amount) }} / Ord: {{ $currency }}{{ number_format($p->order?->total_amount ?? 0) }}
                            <span class="ml-1 font-semibold {{ $amountMatch ? 'text-emerald-700' : 'text-rose-700' }}">{{ $amountMatch ? 'Match' : 'Mismatch' }}</span>
                        </td>
                        <td class="px-4 py-3">Pay: {{ ucfirst($p->status) }} / Ord: {{ ucfirst($p->order?->status ?? 'n/a') }}</td>
                        <td class="px-4 py-3 font-semibold">{{ ucfirst($p->reconciliation_status) }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.finance.reconcile', $p) }}" class="inline-flex items-center gap-1.5">
                                @csrf
                                <select name="reconciliation_status" class="rounded-lg border px-2 py-1">
                                    <option value="matched" @selected($p->reconciliation_status === 'matched')>Matched</option>
                                    <option value="exception" @selected($p->reconciliation_status === 'exception')>Exception</option>
                                    <option value="resolved" @selected($p->reconciliation_status === 'resolved')>Resolved</option>
                                </select>
                                <input type="text" name="reconciliation_notes" value="{{ $p->reconciliation_notes }}" placeholder="Notes" class="rounded-lg border px-2 py-1 w-32">
                                <button class="px-2.5 py-1 rounded-lg bg-stone-950 text-amber-300 font-semibold cursor-pointer">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
</div>
@endsection
