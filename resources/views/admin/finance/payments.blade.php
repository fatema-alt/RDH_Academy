@extends('layouts.admin')
@section('title', 'Payments & Offline Records')
@section('heading', 'Payments & Offline Transactions')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="space-y-6 text-xs">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-stone-200 p-4"><div class="text-[11px] uppercase text-stone-500">Verified Paid</div><div class="text-xl font-bold text-emerald-700">{{ $currency }}{{ number_format($summary['paid']) }}</div></div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4"><div class="text-[11px] uppercase text-stone-500">Pending Value</div><div class="text-xl font-bold text-amber-700">{{ $currency }}{{ number_format($summary['pending']) }}</div></div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4"><div class="text-[11px] uppercase text-stone-500">Failed Attempts</div><div class="text-xl font-bold text-rose-700">{{ $summary['failed'] }}</div></div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4"><div class="text-[11px] uppercase text-stone-500">Offline Verified</div><div class="text-xl font-bold text-stone-900">{{ $summary['offline'] }}</div></div>
    </div>

    @if(auth()->user()->hasAnyPermission('payments.verify|orders.manage'))
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Record Offline Cash / Bank Payment</h2>
            <form method="POST" action="{{ route('admin.finance.offline.store') }}" class="grid md:grid-cols-6 gap-2.5">
                @csrf
                <select name="user_id" required class="rounded-xl border px-3 py-2">
                    <option value="">Student *</option>
                    @foreach($students as $st)<option value="{{ $st->id }}">{{ $st->name }}</option>@endforeach
                </select>
                <select name="course_id" required class="rounded-xl border px-3 py-2">
                    <option value="">Course *</option>
                    @foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach
                </select>
                <select name="gateway" class="rounded-xl border px-3 py-2">
                    <option value="cash">Cash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="bkash">bKash (Offline)</option>
                    <option value="nagad">Nagad (Offline)</option>
                    <option value="rocket">Rocket (Offline)</option>
                </select>
                <input type="number" step="0.01" min="1" name="amount" required placeholder="Amount *" class="rounded-xl border px-3 py-2">
                <input type="text" name="transaction_reference" required placeholder="Receipt / Ref # *" class="rounded-xl border px-3 py-2">
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Record &amp; Unlock</button>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-stone-200 p-4">
        <form method="GET" action="{{ route('admin.finance.payments') }}" class="flex flex-wrap items-center gap-2">
            <select name="status" class="rounded-xl border px-3 py-2">
                <option value="all" @selected($status === 'all')>All Statuses</option>
                @foreach(['pending', 'paid', 'failed', 'cancelled', 'refunded'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <select name="gateway" class="rounded-xl border px-3 py-2">
                <option value="all" @selected($gateway === 'all')>All Gateways</option>
                @foreach(['eps', 'bkash', 'nagad', 'rocket', 'cash', 'bank_transfer'] as $gw)
                    <option value="{{ $gw }}" @selected($gateway === $gw)>{{ strtoupper($gw) }}</option>
                @endforeach
            </select>
            <input type="text" name="q" value="{{ $search }}" placeholder="Search TrxID, order #, student..." class="rounded-xl border px-3 py-2 w-64">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Transaction Ref</th>
                    <th class="px-4 py-3">Order &amp; Student</th>
                    <th class="px-4 py-3">Gateway</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Verified By</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($payments as $p)
                    <tr>
                        <td class="px-4 py-3 font-mono font-semibold">{{ $p->transaction_reference }}</td>
                        <td class="px-4 py-3">
                            @if($p->order)<a href="{{ route('admin.orders.show', $p->order) }}" class="text-amber-700 font-semibold hover:underline">{{ $p->order->order_number }}</a>@endif
                            <div class="text-stone-500">{{ $p->user?->name }}</div>
                        </td>
                        <td class="px-4 py-3 uppercase">{{ $p->gateway }} @if($p->is_offline)<span class="text-[10px] text-amber-700">(Offline)</span>@endif</td>
                        <td class="px-4 py-3 font-semibold">{{ $currency }}{{ number_format($p->amount) }}</td>
                        <td class="px-4 py-3">{{ ucfirst($p->status) }}</td>
                        <td class="px-4 py-3 text-stone-500">{{ $p->verifier?->name ?? 'Automated / Pending' }}</td>
                        <td class="px-4 py-3 text-right">
                            @if(auth()->user()->hasAnyPermission('payments.verify|orders.manage'))
                                <form method="POST" action="{{ route('admin.finance.payments.destroy', $p) }}" class="inline"
                                      onsubmit="return confirm('Delete payment {{ $p->transaction_reference }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Delete payment" aria-label="Delete payment"
                                            class="inline-flex items-center justify-center p-1.5 rounded border border-rose-300 text-rose-700 hover:bg-rose-50 cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6h12zM10 11v6M14 11v6"/></svg>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-stone-500">No payments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
</div>
@endsection
